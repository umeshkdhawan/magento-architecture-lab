from http.server import BaseHTTPRequestHandler, HTTPServer
import json

# Lab-only in-memory idempotency store
processed_requests = {}
request_attempts = {}

class Handler(BaseHTTPRequestHandler):

    def do_POST(self):
        if self.path != "/orders":
            self.send_response(404)
            self.end_headers()
            return

        content_length = int(self.headers.get("Content-Length", 0))
        body = self.rfile.read(content_length)

        request = json.loads(body)
        order_id = request.get("order_id")

        idempotency_key = self.headers.get("Idempotency-Key")
        correlation_id = self.headers.get(
            "X-Correlation-ID", "missing"
        )

        # Duplicate request: do NOT create the order again
        if idempotency_key in processed_requests:
            response = {
                "success": True,
                "duplicate": True,
                "message": f"Order {order_id} already processed"
            }

            print(
                f"DUPLICATE ignored: {idempotency_key} "
                f"correlation_id={correlation_id}",
                flush=True
            )

            self.send_json(200, response)
            return

        # Lab-only configurable failure simulation
        order_number = int(order_id)

        attempts = request_attempts.get(idempotency_key, 0) + 1
        request_attempts[idempotency_key] = attempts

        always_fail = 50300 <= order_number <= 50399
        temporary_fail = (
            50400 <= order_number <= 50499
            and attempts <= 2
        )

        if always_fail or temporary_fail:
            print(
                f"SIMULATED_503: order={order_id}, "
                f"attempt={attempts} "
                f"correlation_id={correlation_id}",
                flush=True
            )

            self.send_json(503, {
                "success": False,
                "message": "ERP temporarily unavailable"
            })
            return

        # Simulate successful ERP order creation
        processed_requests[idempotency_key] = order_id

        response = {
            "success": True,
            "duplicate": False,
            "message": f"ERP order created for Magento order {order_id}"
        }

        print(
            f"CREATED: {idempotency_key} "
            f"correlation_id={correlation_id}",
            flush=True
        )

        self.send_json(201, response)

    def send_json(self, status, response):
        data = json.dumps(response).encode()

        self.send_response(status)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(data)))
        self.end_headers()

        self.wfile.write(data)

    def log_message(self, format, *args):
        print(format % args)


HTTPServer(("0.0.0.0", 8080), Handler).serve_forever()

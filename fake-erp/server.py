from http.server import BaseHTTPRequestHandler, HTTPServer
import json


class Handler(BaseHTTPRequestHandler):

    def do_POST(self):
        if self.path != "/orders":
            self.send_response(404)
            self.end_headers()
            return

        # Simulate ERP outage
        response = {
            "success": False,
            "message": "ERP temporarily unavailable"
        }

        data = json.dumps(response).encode()

        self.send_response(503)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(data)))
        self.end_headers()

        self.wfile.write(data)

    def log_message(self, format, *args):
        print(format % args)


HTTPServer(("0.0.0.0", 8080), Handler).serve_forever()
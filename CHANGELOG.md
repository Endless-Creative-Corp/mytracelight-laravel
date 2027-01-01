# Changelog

## 1.1.0

- Runtime protection: add `MyTraceLight\Laravel\Http\RaspMiddleware` to detect attacks in requests, and set `MYTRACELIGHT_RASP_MODE=block` to reject them. Requires version 1.1 of the PHP SDK.

## 1.0.0

First MyTraceLight release.

- Traces travel in the `mytracelight-trace` header and in `mytracelight-*` baggage members.
- Requests authenticate with `X-MyTraceLight-Auth`; `X-MyTraceLight-Rate-Limits` tells the SDK when to slow down.
- Attributes set by the SDK start with `mytracelight.`, for example `mytracelight.op` and `mytracelight.release`.
- To continue a trace, both services need a MyTraceLight SDK, or OpenTelemetry instrumentation that propagates
  W3C `traceparent`.
- `<meta name="mytracelight-trace">` hands the trace to the browser SDK.

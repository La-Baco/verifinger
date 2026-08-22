using System;
using System.IO;
using System.Net;
using System.Text;
using System.Threading;
using System.Collections.Generic;
using System.Collections;
using System.Web.Script.Serialization;

namespace BiometricService
{
    public class HttpServer
    {
        private readonly HttpListener _listener;
        private readonly DeviceManager _deviceManager;
        private readonly FingerprintEngine _engine;
        private readonly JavaScriptSerializer _serializer;
        private bool _isRunning;

        public HttpServer(string prefix, DeviceManager deviceManager, FingerprintEngine engine)
        {
            _listener = new HttpListener();
            _listener.Prefixes.Add(prefix);
            _deviceManager = deviceManager;
            _engine = engine;
            _serializer = new JavaScriptSerializer();
        }

        public void Start()
        {
            _listener.Start();
            _isRunning = true;
            Console.WriteLine("[Biometric Service] Listening on " + string.Join(", ", new List<string>(_listener.Prefixes).ToArray()));

            while (_isRunning)
            {
                try
                {
                    var context = _listener.GetContext();
                    ThreadPool.QueueUserWorkItem(ProcessRequest, context);
                }
                catch (HttpListenerException)
                {
                    if (!_isRunning) break;
                }
                catch (Exception ex)
                {
                    Console.WriteLine("[Error] Listener exception: " + ex.Message);
                }
            }
        }

        public void Stop()
        {
            _isRunning = false;
            try
            {
                _listener.Stop();
                _deviceManager.Terminate();
            }
            catch {}
        }

        private void ProcessRequest(object state)
        {
            var context = (HttpListenerContext)state;
            var request = context.Request;
            var response = context.Response;

            // Enable CORS for localhost web calls
            response.Headers.Add("Access-Control-Allow-Origin", "*");
            response.Headers.Add("Access-Control-Allow-Methods", "GET, POST, OPTIONS");
            response.Headers.Add("Access-Control-Allow-Headers", "Content-Type, Accept, Authorization");

            if (request.HttpMethod == "OPTIONS")
            {
                response.StatusCode = 200;
                response.Close();
                return;
            }

            string path = request.Url.AbsolutePath.ToLowerInvariant();
            object responseObj = null;

            try
            {
                if (request.HttpMethod == "GET" && (path == "/device/status" || path == "/status"))
                {
                    responseObj = _deviceManager.GetStatus();
                }
                else if (request.HttpMethod == "GET" && (path == "/device/diagnostic" || path == "/diagnostic" || path == "/health"))
                {
                    responseObj = _deviceManager.GetDiagnosticInfo();
                }
                else if (request.HttpMethod == "POST" && (path == "/device/open" || path == "/device/connect"))
                {
                    _deviceManager.Initialize();
                    bool success = _deviceManager.OpenDevice(0);
                    responseObj = new
                    {
                        success = success,
                        status = _deviceManager.GetStatus()
                    };
                }
                else if (request.HttpMethod == "POST" && (path == "/device/close" || path == "/device/disconnect"))
                {
                    _deviceManager.Close();
                    responseObj = new
                    {
                        success = true,
                        message = "Perangkat scanner ZK4500 berhasil ditutup."
                    };
                }
                else if (request.HttpMethod == "POST" && path == "/device/reconnect")
                {
                    _deviceManager.Terminate();
                    _deviceManager.Initialize();
                    bool success = _deviceManager.OpenDevice(0);
                    responseObj = new
                    {
                        success = success,
                        status = _deviceManager.GetStatus()
                    };
                }
                else if (request.HttpMethod == "POST" && path == "/fingerprint/capture")
                {
                    int timeout = 15;
                    string body = ReadBody(request);
                    if (!string.IsNullOrEmpty(body))
                    {
                        var dict = _serializer.Deserialize<Dictionary<string, object>>(body);
                        if (dict != null && dict.ContainsKey("timeout_seconds") && dict["timeout_seconds"] != null)
                        {
                            timeout = Convert.ToInt32(dict["timeout_seconds"]);
                        }
                    }
                    responseObj = _engine.Capture(timeout);
                }
                else if (request.HttpMethod == "POST" && path == "/fingerprint/enroll")
                {
                    responseObj = _engine.Enroll(30);
                }
                else if (request.HttpMethod == "POST" && path == "/fingerprint/verify")
                {
                    string body = ReadBody(request);
                    var dict = _serializer.Deserialize<Dictionary<string, object>>(body);
                    string src = "";
                    string tgt = "";
                    if (dict != null)
                    {
                        if (dict.ContainsKey("source_template") && dict["source_template"] != null)
                            src = dict["source_template"].ToString();
                        if (dict.ContainsKey("target_template") && dict["target_template"] != null)
                            tgt = dict["target_template"].ToString();
                    }
                    responseObj = _engine.Verify(src, tgt);
                }
                else if (request.HttpMethod == "POST" && path == "/fingerprint/identify")
                {
                    string body = ReadBody(request);
                    var dict = _serializer.Deserialize<Dictionary<string, object>>(body);
                    var list = new List<TemplateRecord>();
                    int timeout = 15;

                    if (dict != null)
                    {
                        if (dict.ContainsKey("timeout_seconds") && dict["timeout_seconds"] != null)
                        {
                            timeout = Convert.ToInt32(dict["timeout_seconds"]);
                        }

                        if (dict.ContainsKey("templates"))
                        {
                            ArrayList arr = dict["templates"] as ArrayList;
                            if (arr != null)
                            {
                                foreach (var item in arr)
                                {
                                    Dictionary<string, object> itemDict = item as Dictionary<string, object>;
                                    if (itemDict != null)
                                    {
                                        string pType = (itemDict.ContainsKey("person_type") && itemDict["person_type"] != null) ? itemDict["person_type"].ToString() : "";
                                        string fName = (itemDict.ContainsKey("finger_name") && itemDict["finger_name"] != null) ? itemDict["finger_name"].ToString() : "";
                                        string tmpl = (itemDict.ContainsKey("template") && itemDict["template"] != null) ? itemDict["template"].ToString() : "";
                                        int pId = itemDict.ContainsKey("person_id") ? Convert.ToInt32(itemDict["person_id"]) : 0;

                                        list.Add(new TemplateRecord
                                        {
                                            person_id = pId,
                                            person_type = pType,
                                            finger_name = fName,
                                            template = tmpl
                                        });
                                    }
                                }
                            }
                        }
                    }

                    responseObj = _engine.Identify(list, timeout);
                }
                else if (request.HttpMethod == "POST" && path == "/attendance/session/start")
                {
                    string body = ReadBody(request);
                    var dict = _serializer.Deserialize<Dictionary<string, object>>(body);
                    var list = new List<TemplateRecord>();

                    if (dict != null && dict.ContainsKey("templates"))
                    {
                        ArrayList arr = dict["templates"] as ArrayList;
                        if (arr != null)
                        {
                            foreach (var item in arr)
                            {
                                Dictionary<string, object> itemDict = item as Dictionary<string, object>;
                                if (itemDict != null)
                                {
                                    string pType = (itemDict.ContainsKey("person_type") && itemDict["person_type"] != null) ? itemDict["person_type"].ToString() : "";
                                    string fName = (itemDict.ContainsKey("finger_name") && itemDict["finger_name"] != null) ? itemDict["finger_name"].ToString() : "";
                                    string tmpl = (itemDict.ContainsKey("template") && itemDict["template"] != null) ? itemDict["template"].ToString() : "";
                                    int pId = itemDict.ContainsKey("person_id") ? Convert.ToInt32(itemDict["person_id"]) : 0;

                                    list.Add(new TemplateRecord
                                    {
                                        person_id = pId,
                                        person_type = pType,
                                        finger_name = fName,
                                        template = tmpl
                                    });
                                }
                            }
                        }
                    }

                    responseObj = _engine.StartAttendanceSession(list);
                }
                else if (request.HttpMethod == "GET" && path == "/attendance/session/poll")
                {
                    responseObj = _engine.PollAttendanceSession();
                }
                else if (request.HttpMethod == "POST" && path == "/attendance/session/stop")
                {
                    responseObj = _engine.StopAttendanceSession();
                }
                else
                {
                    response.StatusCode = 404;
                    responseObj = new { success = false, message = "Endpoint tidak ditemukan: " + path };
                }
            }
            catch (Exception ex)
            {
                response.StatusCode = 500;
                responseObj = new { success = false, message = "Terjadi kesalahan internal service: " + ex.Message };
            }

            try
            {
                string json = _serializer.Serialize(responseObj);
                byte[] buffer = Encoding.UTF8.GetBytes(json);
                response.ContentType = "application/json; charset=utf-8";
                response.ContentLength64 = buffer.Length;
                response.OutputStream.Write(buffer, 0, buffer.Length);
                response.OutputStream.Close();
            }
            catch {}
        }

        private string ReadBody(HttpListenerRequest request)
        {
            using (var reader = new StreamReader(request.InputStream, request.ContentEncoding))
            {
                return reader.ReadToEnd();
            }
        }
    }
}

using System;
using System.Collections.Generic;
using System.IO;
using System.Text;
using System.Threading;
using libzkfpcsharp;

namespace BiometricService
{
    public class FingerprintEngine
    {
        private readonly DeviceManager _deviceManager;
        private static readonly object _operationLock = new object();

        public FingerprintEngine(DeviceManager deviceManager)
        {
            _deviceManager = deviceManager;
        }

        public object Capture(int timeoutSeconds = 15)
        {
            lock (_operationLock)
            {
                if (!_deviceManager.OpenDevice(0))
                {
                    return new
                    {
                        success = false,
                        message = "Perangkat fingerprint ZK4500 tidak terhubung atau gagal dibuka."
                    };
                }

                int width = _deviceManager.ImageWidth > 0 ? _deviceManager.ImageWidth : 300;
                int height = _deviceManager.ImageHeight > 0 ? _deviceManager.ImageHeight : 400;
                byte[] fpBuffer = new byte[width * height];
                byte[] capTmp = new byte[2048];

                DateTime deadline = DateTime.Now.AddSeconds(timeoutSeconds);

                while (DateTime.Now < deadline)
                {
                    int cbCapTmp = 2048;
                    int ret = zkfp2.AcquireFingerprint(_deviceManager.DevHandle, fpBuffer, capTmp, ref cbCapTmp);

                    if (ret == zkfperrdef.ZKFP_ERR_OK && cbCapTmp > 0)
                    {
                        string templateBase64 = zkfp2.BlobToBase64(capTmp, cbCapTmp);
                        WaitForFingerRelease(1500);
                        return new
                        {
                            success = true,
                            message = "Sidik jari berhasil diambil.",
                            template = templateBase64,
                            template_length = cbCapTmp
                        };
                    }

                    Thread.Sleep(100);
                }

                return new
                {
                    success = false,
                    status = "no_fingerprint",
                    action = "timeout",
                    message = "Waktu habis (timeout). Tidak ada sidik jari yang ditempelkan ke sensor."
                };
            }
        }

        private void WaitForFingerRelease(int maxWaitMs = 2000)
        {
            try
            {
                int width = _deviceManager.ImageWidth > 0 ? _deviceManager.ImageWidth : 300;
                int height = _deviceManager.ImageHeight > 0 ? _deviceManager.ImageHeight : 400;
                byte[] fpBuffer = new byte[width * height];
                byte[] capTmp = new byte[2048];
                DateTime deadline = DateTime.Now.AddMilliseconds(maxWaitMs);

                while (DateTime.Now < deadline)
                {
                    int cbCapTmp = 2048;
                    int ret = zkfp2.AcquireFingerprint(_deviceManager.DevHandle, fpBuffer, capTmp, ref cbCapTmp);
                    if (ret != zkfperrdef.ZKFP_ERR_OK || cbCapTmp <= 0)
                    {
                        break;
                    }
                    Thread.Sleep(100);
                }
            }
            catch {}
        }

        public object Enroll(int timeoutSeconds = 30)
        {
            lock (_operationLock)
            {
                if (!_deviceManager.OpenDevice(0))
                {
                    return new
                    {
                        success = false,
                        message = "Perangkat fingerprint ZK4500 tidak terhubung atau gagal dibuka."
                    };
                }

                int width = _deviceManager.ImageWidth > 0 ? _deviceManager.ImageWidth : 300;
                int height = _deviceManager.ImageHeight > 0 ? _deviceManager.ImageHeight : 400;
                byte[] fpBuffer = new byte[width * height];

                byte[][] regTmps = new byte[3][];
                for (int i = 0; i < 3; i++)
                {
                    regTmps[i] = new byte[2048];
                }

                int enrolledSteps = 0;
                DateTime deadline = DateTime.Now.AddSeconds(timeoutSeconds);

                while (DateTime.Now < deadline && enrolledSteps < 3)
                {
                    byte[] currentCap = new byte[2048];
                    int cbCap = 2048;

                    int ret = zkfp2.AcquireFingerprint(_deviceManager.DevHandle, fpBuffer, currentCap, ref cbCap);
                    if (ret == zkfperrdef.ZKFP_ERR_OK && cbCap > 0)
                    {
                        // Check if it matches the previous press if already have >= 1 press
                        if (enrolledSteps > 0)
                        {
                            int matchScore = zkfp2.DBMatch(_deviceManager.DbHandle, currentCap, regTmps[enrolledSteps - 1]);
                            if (matchScore <= 0)
                            {
                                // Different finger detected during registration
                                return new
                                {
                                    success = false,
                                    message = "Jari yang ditempelkan berbeda dari pemindaian sebelumnya. Silakan gunakan jari yang sama sebanyak 3 kali."
                                };
                            }
                        }

                        Array.Copy(currentCap, regTmps[enrolledSteps], cbCap);
                        enrolledSteps++;

                        if (enrolledSteps < 3)
                        {
                            // Wait a short moment for user to lift finger
                            Thread.Sleep(800);
                        }
                    }

                    Thread.Sleep(100);
                }

                if (enrolledSteps < 3)
                {
                    return new
                    {
                        success = false,
                        message = "Waktu pendaftaran habis. Gagal menyelesaikan 3 kali pemindaian jari."
                    };
                }

                byte[] masterRegTemp = new byte[2048];
                int cbRegTemp = 2048;

                int mergeRet = zkfp2.DBMerge(_deviceManager.DbHandle, regTmps[0], regTmps[1], regTmps[2], masterRegTemp, ref cbRegTemp);
                if (mergeRet == zkfperrdef.ZKFP_ERR_OK && cbRegTemp > 0)
                {
                    string masterTemplateBase64 = zkfp2.BlobToBase64(masterRegTemp, cbRegTemp);
                    return new
                    {
                        success = true,
                        message = "Pendaftaran sidik jari berhasil (3 pemindaian digabungkan).",
                        template = masterTemplateBase64,
                        template_length = cbRegTemp
                    };
                }

                return new
                {
                    success = false,
                    message = "Gagal menggabungkan template sidik jari. Error code: " + mergeRet
                };
            }
        }

        public object Verify(string sourceTemplateBase64, string targetTemplateBase64)
        {
            lock (_operationLock)
            {
                if (!_deviceManager.OpenDevice(0))
                {
                    return new
                    {
                        success = false,
                        message = "Perangkat fingerprint ZK4500 tidak terhubung atau gagal dibuka."
                    };
                }

                if (string.IsNullOrEmpty(sourceTemplateBase64) || string.IsNullOrEmpty(targetTemplateBase64))
                {
                    return new
                    {
                        success = false,
                        message = "Template sidik jari tidak boleh kosong."
                    };
                }

                byte[] sourceBytes = zkfp2.Base64ToBlob(sourceTemplateBase64);
                byte[] targetBytes = zkfp2.Base64ToBlob(targetTemplateBase64);

                if (sourceBytes == null || targetBytes == null || sourceBytes.Length == 0 || targetBytes.Length == 0)
                {
                    return new
                    {
                        success = false,
                        message = "Format template Base64 tidak valid."
                    };
                }

                int score = zkfp2.DBMatch(_deviceManager.DbHandle, sourceBytes, targetBytes);

                return new
                {
                    success = score > 0,
                    score = score,
                    matched = score >= 50,
                    message = score >= 50 ? "Sidik jari cocok (skor: " + score + ")." : "Sidik jari tidak cocok (skor: " + score + ")."
                };
            }
        }

        public object Identify(List<TemplateRecord> templates, int timeoutSeconds = 15)
        {
            lock (_operationLock)
            {
                if (!_deviceManager.OpenDevice(0))
                {
                    return new
                    {
                        success = false,
                        message = "Perangkat fingerprint ZK4500 tidak terhubung atau gagal dibuka."
                    };
                }

                if (templates == null || templates.Count == 0)
                {
                    return new
                    {
                        success = false,
                        message = "Tidak ada template sidik jari terdaftar untuk dicocokkan."
                    };
                }

                // Clear and populate DB cache
                zkfp2.DBClear(_deviceManager.DbHandle);

                Dictionary<int, TemplateRecord> lookup = new Dictionary<int, TemplateRecord>();
                int fidCounter = 1;

                foreach (var item in templates)
                {
                    if (!string.IsNullOrEmpty(item.template))
                    {
                        byte[] blob = zkfp2.Base64ToBlob(item.template);
                        if (blob != null && blob.Length > 0)
                        {
                            int addRet = zkfp2.DBAdd(_deviceManager.DbHandle, fidCounter, blob);
                            if (addRet == zkfperrdef.ZKFP_ERR_OK)
                            {
                                lookup[fidCounter] = item;
                                fidCounter++;
                            }
                        }
                    }
                }

                int width = _deviceManager.ImageWidth > 0 ? _deviceManager.ImageWidth : 300;
                int height = _deviceManager.ImageHeight > 0 ? _deviceManager.ImageHeight : 400;
                byte[] fpBuffer = new byte[width * height];
                byte[] capTmp = new byte[2048];

                DateTime deadline = DateTime.Now.AddSeconds(timeoutSeconds);

                while (DateTime.Now < deadline)
                {
                    int cbCapTmp = 2048;
                    int ret = zkfp2.AcquireFingerprint(_deviceManager.DevHandle, fpBuffer, capTmp, ref cbCapTmp);

                    if (ret == zkfperrdef.ZKFP_ERR_OK && cbCapTmp > 0)
                    {
                        int matchedFid = 0;
                        int score = 0;

                        int idRet = zkfp2.DBIdentify(_deviceManager.DbHandle, capTmp, ref matchedFid, ref score);

                        // Wait for finger to be released from sensor to prevent multiple duplicate scans
                        WaitForFingerRelease(2000);

                        if (idRet == zkfperrdef.ZKFP_ERR_OK && matchedFid > 0 && lookup.ContainsKey(matchedFid))
                        {
                            var matchedRecord = lookup[matchedFid];
                            return new
                            {
                                success = true,
                                status = "recognized",
                                action = "matched",
                                message = "Identifikasi sidik jari berhasil!",
                                matched_id = matchedRecord.person_id,
                                matched_type = matchedRecord.person_type,
                                finger_name = matchedRecord.finger_name,
                                score = score
                            };
                        }
                        else
                        {
                            return new
                            {
                                success = false,
                                status = "fingerprint_not_found",
                                action = "fingerprint_not_found",
                                message = "Sidik jari tidak cocok dengan data terdaftar."
                            };
                        }
                    }

                    Thread.Sleep(100);
                }

                return new
                {
                    success = false,
                    status = "no_fingerprint",
                    action = "timeout",
                    message = "Waktu habis (timeout). Tidak ada sidik jari yang ditempelkan."
                };
            }
        }

        private Thread _sessionThread = null;
        private bool _isSessionRunning = false;
        private readonly object _sessionLock = new object();
        private readonly Queue<object> _eventQueue = new Queue<object>();
        private Dictionary<int, TemplateRecord> _sessionLookup = new Dictionary<int, TemplateRecord>();

        public object StartAttendanceSession(List<TemplateRecord> templates)
        {
            lock (_operationLock)
            {
                StopAttendanceSession();

                if (!_deviceManager.OpenDevice(0))
                {
                    return new
                    {
                        success = false,
                        message = "Perangkat fingerprint ZK4500 tidak terhubung atau gagal dibuka."
                    };
                }

                // Populate DB templates in-memory once
                zkfp2.DBClear(_deviceManager.DbHandle);
                _sessionLookup.Clear();
                int fidCounter = 1;

                if (templates != null)
                {
                    foreach (var item in templates)
                    {
                        if (!string.IsNullOrEmpty(item.template))
                        {
                            byte[] blob = zkfp2.Base64ToBlob(item.template);
                            if (blob != null && blob.Length > 0)
                            {
                                int addRet = zkfp2.DBAdd(_deviceManager.DbHandle, fidCounter, blob);
                                if (addRet == zkfperrdef.ZKFP_ERR_OK)
                                {
                                    _sessionLookup[fidCounter] = item;
                                    fidCounter++;
                                }
                            }
                        }
                    }
                }

                lock (_sessionLock)
                {
                    _eventQueue.Clear();
                    _isSessionRunning = true;
                    _sessionThread = new Thread(AttendanceSessionWorker)
                    {
                        IsBackground = true,
                        Name = "ZK4500_AttendanceListener"
                    };
                    _sessionThread.Start();
                }

                return new
                {
                    success = true,
                    status = "listening",
                    template_count = _sessionLookup.Count,
                    message = "Sesi listening fingerprint absensi aktif."
                };
            }
        }

        private void AttendanceSessionWorker()
        {
            int width = _deviceManager.ImageWidth > 0 ? _deviceManager.ImageWidth : 284;
            int height = _deviceManager.ImageHeight > 0 ? _deviceManager.ImageHeight : 369;
            byte[] fpBuffer = new byte[width * height];
            byte[] capTmp = new byte[2048];

            while (_isSessionRunning)
            {
                try
                {
                    if (_deviceManager.DevHandle == IntPtr.Zero)
                    {
                        Thread.Sleep(200);
                        continue;
                    }

                    int cbCapTmp = 2048;
                    int ret = zkfp2.AcquireFingerprint(_deviceManager.DevHandle, fpBuffer, capTmp, ref cbCapTmp);

                    if (ret == zkfperrdef.ZKFP_ERR_OK && cbCapTmp > 0)
                    {
                        int matchedFid = 0;
                        int score = 0;
                        int idRet = zkfp2.DBIdentify(_deviceManager.DbHandle, capTmp, ref matchedFid, ref score);

                        // Wait for finger to be released from sensor to prevent multiple duplicate scans
                        WaitForFingerRelease(2500);

                        object evt;
                        if (idRet == zkfperrdef.ZKFP_ERR_OK && matchedFid > 0 && _sessionLookup.ContainsKey(matchedFid))
                        {
                            var matchedRecord = _sessionLookup[matchedFid];
                            evt = new
                            {
                                success = true,
                                status = "recognized",
                                action = "matched",
                                message = "Identifikasi sidik jari berhasil!",
                                matched_id = matchedRecord.person_id,
                                matched_type = matchedRecord.person_type,
                                finger_name = matchedRecord.finger_name,
                                score = score,
                                timestamp = DateTime.Now.ToString("o")
                            };
                        }
                        else
                        {
                            evt = new
                            {
                                success = false,
                                status = "fingerprint_not_found",
                                action = "fingerprint_not_found",
                                message = "Sidik jari tidak cocok dengan data terdaftar.",
                                timestamp = DateTime.Now.ToString("o")
                            };
                        }

                        lock (_sessionLock)
                        {
                            _eventQueue.Enqueue(evt);
                        }
                    }
                    else
                    {
                        Thread.Sleep(80);
                    }
                }
                catch
                {
                    Thread.Sleep(200);
                }
            }
        }

        public object PollAttendanceSession()
        {
            lock (_sessionLock)
            {
                if (!_isSessionRunning)
                {
                    return new
                    {
                        success = false,
                        active = false,
                        status = "inactive",
                        has_event = false,
                        message = "Sesi listening belum berjalan."
                    };
                }

                if (_eventQueue.Count > 0)
                {
                    object nextEvent = _eventQueue.Dequeue();
                    return new
                    {
                        success = true,
                        active = true,
                        has_event = true,
                        status = "event_ready",
                        @event = nextEvent
                    };
                }

                return new
                {
                    success = true,
                    active = true,
                    has_event = false,
                    status = "waiting_for_finger",
                    message = "Menunggu sentuhan sidik jari pada sensor..."
                };
            }
        }

        public object StopAttendanceSession()
        {
            lock (_sessionLock)
            {
                _isSessionRunning = false;
                if (_sessionThread != null && _sessionThread.IsAlive)
                {
                    try
                    {
                        _sessionThread.Join(500);
                    }
                    catch {}
                    _sessionThread = null;
                }
                _eventQueue.Clear();
                _sessionLookup.Clear();
            }

            return new
            {
                success = true,
                message = "Sesi listening fingerprint absensi dihentikan."
            };
        }
    }

    public class TemplateRecord
    {
        public int person_id { get; set; }
        public string person_type { get; set; }
        public string finger_name { get; set; }
        public string template { get; set; }
    }
}

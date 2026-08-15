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
                    message = "Waktu habis (timeout). Tidak ada sidik jari yang ditempelkan ke sensor."
                };
            }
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
                        if (idRet == zkfperrdef.ZKFP_ERR_OK && matchedFid > 0 && lookup.ContainsKey(matchedFid))
                        {
                            var matchedRecord = lookup[matchedFid];
                            return new
                            {
                                success = true,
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
                                message = "Sidik jari tidak dikenali di dalam database sekolah."
                            };
                        }
                    }

                    Thread.Sleep(100);
                }

                return new
                {
                    success = false,
                    message = "Waktu habis (timeout). Tidak ada sidik jari yang ditempelkan."
                };
            }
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

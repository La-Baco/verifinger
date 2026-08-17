using System;
using System.Threading;
using libzkfpcsharp;

namespace BiometricService
{
    public class DeviceManager
    {
        private static readonly object _lock = new object();
        private IntPtr _devHandle = IntPtr.Zero;
        private IntPtr _dbHandle = IntPtr.Zero;
        private bool _isInitialized = false;
        private int _deviceCount = 0;
        private int _imgWidth = 0;
        private int _imgHeight = 0;

        public IntPtr DevHandle { get { return _devHandle; } }
        public IntPtr DbHandle { get { return _dbHandle; } }
        public bool IsConnected { get { return _devHandle != IntPtr.Zero; } }
        public int DeviceCount { get { return _deviceCount; } }
        public int ImageWidth { get { return _imgWidth; } }
        public int ImageHeight { get { return _imgHeight; } }

        public bool Initialize()
        {
            lock (_lock)
            {
                if (_isInitialized) return true;

                int ret = zkfp2.Init();
                if (ret == zkfperrdef.ZKFP_ERR_OK || ret == zkfperrdef.ZKFP_ERR_ALREADY_INIT)
                {
                    _isInitialized = true;
                    _deviceCount = zkfp2.GetDeviceCount();
                    return true;
                }

                _isInitialized = false;
                _deviceCount = 0;
                return false;
            }
        }

        public bool OpenDevice(int deviceIndex = 0)
        {
            lock (_lock)
            {
                if (_devHandle != IntPtr.Zero)
                {
                    return true;
                }

                if (!_isInitialized)
                {
                    Initialize();
                }

                _devHandle = zkfp2.OpenDevice(deviceIndex);
                if (_devHandle == IntPtr.Zero)
                {
                    return false;
                }

                _dbHandle = zkfp2.DBInit();
                if (_dbHandle == IntPtr.Zero)
                {
                    zkfp2.CloseDevice(_devHandle);
                    _devHandle = IntPtr.Zero;
                    return false;
                }

                _deviceCount = 1;
                _imgWidth = 284;
                _imgHeight = 369;

                try
                {
                    byte[] paramValue = new byte[4];
                    int size = 4;
                    if (zkfp2.GetParameters(_devHandle, 1, paramValue, ref size) == zkfperrdef.ZKFP_ERR_OK)
                    {
                        zkfp2.ByteArray2Int(paramValue, ref _imgWidth);
                    }

                    size = 4;
                    if (zkfp2.GetParameters(_devHandle, 2, paramValue, ref size) == zkfperrdef.ZKFP_ERR_OK)
                    {
                        zkfp2.ByteArray2Int(paramValue, ref _imgHeight);
                    }
                }
                catch {}

                if (_imgWidth <= 0) _imgWidth = 284;
                if (_imgHeight <= 0) _imgHeight = 369;

                return true;
            }
        }

        public void Close()
        {
            lock (_lock)
            {
                if (_dbHandle != IntPtr.Zero)
                {
                    try { zkfp2.DBFree(_dbHandle); } catch {}
                    _dbHandle = IntPtr.Zero;
                }

                if (_devHandle != IntPtr.Zero)
                {
                    try { zkfp2.CloseDevice(_devHandle); } catch {}
                    _devHandle = IntPtr.Zero;
                }
            }
        }

        public void Terminate()
        {
            lock (_lock)
            {
                Close();
                if (_isInitialized)
                {
                    try { zkfp2.Terminate(); } catch {}
                    _isInitialized = false;
                }
                _deviceCount = 0;
            }
        }

        public object GetStatus()
        {
            lock (_lock)
            {
                if (_devHandle != IntPtr.Zero)
                {
                    return new
                    {
                        connected = true,
                        is_opened = true,
                        device_count = 1,
                        device_name = "ZKTeco ZK4500 USB Fingerprint Reader",
                        image_width = _imgWidth > 0 ? _imgWidth : 284,
                        image_height = _imgHeight > 0 ? _imgHeight : 369,
                        status = "ready",
                        message = "Perangkat ZK4500 terhubung dan siap digunakan."
                    };
                }

                bool opened = OpenDevice(0);
                if (opened && _devHandle != IntPtr.Zero)
                {
                    return new
                    {
                        connected = true,
                        is_opened = true,
                        device_count = 1,
                        device_name = "ZKTeco ZK4500 USB Fingerprint Reader",
                        image_width = _imgWidth > 0 ? _imgWidth : 284,
                        image_height = _imgHeight > 0 ? _imgHeight : 369,
                        status = "ready",
                        message = "Perangkat ZK4500 terhubung dan siap digunakan."
                    };
                }

                return new
                {
                    connected = false,
                    is_opened = false,
                    device_count = 0,
                    device_name = "ZKTeco ZK4500 USB Fingerprint Reader",
                    image_width = 284,
                    image_height = 369,
                    status = "disconnected",
                    message = "Perangkat ZK4500 tidak terdeteksi pada port USB."
                };
            }
        }
    }
}

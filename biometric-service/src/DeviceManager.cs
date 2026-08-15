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
                if (!_isInitialized)
                {
                    if (!Initialize()) return false;
                }

                _deviceCount = zkfp2.GetDeviceCount();
                if (_deviceCount <= 0)
                {
                    Close();
                    return false;
                }

                if (_devHandle != IntPtr.Zero)
                {
                    // Check if current handle is still responsive
                    byte[] probe = new byte[4];
                    int probeSize = 4;
                    int probeRet = zkfp2.GetParameters(_devHandle, 1, probe, ref probeSize);
                    if (probeRet == zkfperrdef.ZKFP_ERR_OK)
                    {
                        return true;
                    }

                    Close();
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

                // Query Image Dimensions
                byte[] paramValue = new byte[4];
                int size = 4;
                zkfp2.GetParameters(_devHandle, 1, paramValue, ref size);
                zkfp2.ByteArray2Int(paramValue, ref _imgWidth);

                size = 4;
                zkfp2.GetParameters(_devHandle, 2, paramValue, ref size);
                zkfp2.ByteArray2Int(paramValue, ref _imgHeight);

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

                _imgWidth = 0;
                _imgHeight = 0;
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
                // To accurately detect plug/unplug events, re-enumerate driver
                Terminate();
                Initialize();

                _deviceCount = zkfp2.GetDeviceCount();
                if (_deviceCount > 0)
                {
                    OpenDevice(0);
                }
                else
                {
                    Close();
                }

                bool connected = (_devHandle != IntPtr.Zero && _deviceCount > 0);

                return new
                {
                    connected = connected,
                    device_count = _deviceCount,
                    device_name = "ZKTeco ZK4500 USB Fingerprint Reader",
                    image_width = _imgWidth,
                    image_height = _imgHeight,
                    status = connected ? "ready" : "no_device_connected",
                    message = connected ? "Perangkat ZK4500 terhubung dan siap digunakan." : "Perangkat ZK4500 tidak terdeteksi pada port USB."
                };
            }
        }
    }
}

using System;
using System.IO;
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
        private bool _sdkDllLoaded = false;
        private int _deviceCount = 0;
        private int _imgWidth = 284;
        private int _imgHeight = 369;
        private int _initRetCode = -999;
        private int _openRetCode = -999;
        private int _lastErrorCode = 0;
        private string _lastErrorMessage = "";

        public IntPtr DevHandle { get { return _devHandle; } }
        public IntPtr DbHandle { get { return _dbHandle; } }
        public bool IsConnected { get { return _devHandle != IntPtr.Zero; } }
        public int DeviceCount { get { return _deviceCount; } }
        public int ImageWidth { get { return _imgWidth; } }
        public int ImageHeight { get { return _imgHeight; } }

        public static string GetErrorName(int errorCode)
        {
            switch (errorCode)
            {
                case 0: return "ZKFP_ERR_OK (0): Operasi berhasil";
                case 1: return "ZKFP_ERR_ALREADY_INIT (1): SDK sudah diinisialisasi sebelumnya";
                case -1: return "ZKFP_ERR_INITLIB (-1): Gagal menginisialisasi pustaka algoritma biometrik";
                case -2: return "ZKFP_ERR_INIT (-2): Gagal menginisialisasi sensor/driver USB ZKTeco";
                case -3: return "ZKFP_ERR_NO_DEVICE (-3): Tidak ada perangkat scanner ZK4500 yang terhubung";
                case -4: return "ZKFP_ERR_NOT_SUPPORT (-4): Tipe perangkat scanner tidak didukung";
                case -5: return "ZKFP_ERR_INVALID_PARAM (-5): Parameter SDK tidak valid";
                case -17: return "ZKFP_ERR_OPEN (-17): Gagal membuka perangkat scanner (device sibuk atau permission)";
                case -18: return "ZKFP_ERR_INVALID_HANDLE (-18): Handle perangkat tidak valid";
                case -20: return "ZKFP_ERR_CAPTURE (-20): Gagal menangkap citra sidik jari";
                case -22: return "ZKFP_ERR_MERGE (-22): Gagal menggabungkan sampel sidik jari (enrollment)";
                case -24: return "ZKFP_ERR_ALREADY_OPENED (-24): Perangkat scanner sudah dalam keadaan terbuka";
                case -999: return "NOT_ATTEMPTED (-999): Belum dicoba";
                default: return "UNKNOWN_ERROR (" + errorCode + "): Kode error tidak dikenal";
            }
        }

        public bool Initialize()
        {
            lock (_lock)
            {
                if (_isInitialized)
                {
                    _sdkDllLoaded = true;
                    return true;
                }

                try
                {
                    int ret = zkfp2.Init();
                    _initRetCode = ret;
                    _sdkDllLoaded = true;

                    if (ret == zkfperrdef.ZKFP_ERR_OK || ret == zkfperrdef.ZKFP_ERR_ALREADY_INIT)
                    {
                        _isInitialized = true;
                        _deviceCount = zkfp2.GetDeviceCount();
                        _lastErrorCode = zkfperrdef.ZKFP_ERR_OK;
                        _lastErrorMessage = "Inisialisasi SDK ZKTeco berhasil (" + _deviceCount + " perangkat ditemukan).";
                        return true;
                    }

                    _isInitialized = false;
                    _deviceCount = 0;
                    _lastErrorCode = ret;
                    _lastErrorMessage = GetErrorName(ret);
                    return false;
                }
                catch (DllNotFoundException dllEx)
                {
                    _sdkDllLoaded = false;
                    _isInitialized = false;
                    _deviceCount = 0;
                    _lastErrorCode = -1001;
                    _lastErrorMessage = "DLL ZKTeco (libzkfp.dll) tidak ditemukan: " + dllEx.Message;
                    return false;
                }
                catch (BadImageFormatException archEx)
                {
                    _sdkDllLoaded = false;
                    _isInitialized = false;
                    _deviceCount = 0;
                    _lastErrorCode = -1002;
                    _lastErrorMessage = "Arsitektur DLL ZKTeco tidak cocok (pastikan x64): " + archEx.Message;
                    return false;
                }
                catch (Exception ex)
                {
                    _sdkDllLoaded = false;
                    _isInitialized = false;
                    _deviceCount = 0;
                    _lastErrorCode = -1000;
                    _lastErrorMessage = "Exception saat inisialisasi SDK: " + ex.Message;
                    return false;
                }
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
                    if (!Initialize())
                    {
                        return false;
                    }
                }

                try
                {
                    _devHandle = zkfp2.OpenDevice(deviceIndex);
                    if (_devHandle == IntPtr.Zero)
                    {
                        _openRetCode = zkfperrdef.ZKFP_ERR_OPEN;
                        _lastErrorCode = zkfperrdef.ZKFP_ERR_OPEN;
                        _lastErrorMessage = "Gagal membuka perangkat scanner (index: " + deviceIndex + "). Pastikan scanner terpasang dan driver telah terinstal.";
                        return false;
                    }

                    _openRetCode = zkfperrdef.ZKFP_ERR_OK;

                    _dbHandle = zkfp2.DBInit();
                    if (_dbHandle == IntPtr.Zero)
                    {
                        zkfp2.CloseDevice(_devHandle);
                        _devHandle = IntPtr.Zero;
                        _lastErrorCode = zkfperrdef.ZKFP_ERR_INITLIB;
                        _lastErrorMessage = "Gagal menginisialisasi DB biometrik SDK.";
                        return false;
                    }

                    _deviceCount = Math.Max(1, zkfp2.GetDeviceCount());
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

                    _lastErrorCode = zkfperrdef.ZKFP_ERR_OK;
                    _lastErrorMessage = "Perangkat ZK4500 berhasil dibuka dan siap digunakan.";
                    return true;
                }
                catch (Exception ex)
                {
                    _lastErrorCode = -1003;
                    _lastErrorMessage = "Exception saat membuka perangkat: " + ex.Message;
                    return false;
                }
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
                        device_count = _deviceCount > 0 ? _deviceCount : 1,
                        device_name = "ZKTeco ZK4500 USB Fingerprint Reader",
                        image_width = _imgWidth > 0 ? _imgWidth : 284,
                        image_height = _imgHeight > 0 ? _imgHeight : 369,
                        status = "ready",
                        message = "Perangkat ZK4500 terhubung dan siap digunakan.",
                        sdk_dll_loaded = _sdkDllLoaded,
                        error_code = _lastErrorCode,
                        error_name = GetErrorName(_lastErrorCode)
                    };
                }

                bool opened = OpenDevice(0);
                if (opened && _devHandle != IntPtr.Zero)
                {
                    return new
                    {
                        connected = true,
                        is_opened = true,
                        device_count = _deviceCount > 0 ? _deviceCount : 1,
                        device_name = "ZKTeco ZK4500 USB Fingerprint Reader",
                        image_width = _imgWidth > 0 ? _imgWidth : 284,
                        image_height = _imgHeight > 0 ? _imgHeight : 369,
                        status = "ready",
                        message = "Perangkat ZK4500 terhubung dan siap digunakan.",
                        sdk_dll_loaded = _sdkDllLoaded,
                        error_code = _lastErrorCode,
                        error_name = GetErrorName(_lastErrorCode)
                    };
                }

                return new
                {
                    connected = false,
                    is_opened = false,
                    device_count = _deviceCount,
                    device_name = "ZKTeco ZK4500 USB Fingerprint Reader",
                    image_width = 284,
                    image_height = 369,
                    status = "disconnected",
                    message = !string.IsNullOrEmpty(_lastErrorMessage) ? _lastErrorMessage : "Perangkat ZK4500 tidak terdeteksi pada port USB.",
                    sdk_dll_loaded = _sdkDllLoaded,
                    error_code = _lastErrorCode,
                    error_name = GetErrorName(_lastErrorCode)
                };
            }
        }

        public object GetDiagnosticInfo()
        {
            lock (_lock)
            {
                bool isOpened = _devHandle != IntPtr.Zero;
                if (!isOpened)
                {
                    isOpened = OpenDevice(0);
                }

                string baseDir = AppDomain.CurrentDomain.BaseDirectory;
                string libzkfpPath = Path.Combine(baseDir, "libzkfp.dll");
                string fpslibPath = Path.Combine(baseDir, "fpslib.dll");
                string zkfinger10Path = Path.Combine(baseDir, "zkfinger10.dll");
                string libusbPath = Path.Combine(baseDir, "libusb0.dll");

                return new
                {
                    service = "BiometricService",
                    version = "1.2",
                    port = 8088,
                    process_architecture = Environment.Is64BitProcess ? "x64" : "x86",
                    dotnet_runtime = Environment.Version.ToString(),
                    base_directory = baseDir,
                    sdk_dll_loaded = _sdkDllLoaded,
                    sdk_dll_path = libzkfpPath,
                    sdk_dll_exists = File.Exists(libzkfpPath),
                    fpslib_exists = File.Exists(fpslibPath),
                    zkfinger10_exists = File.Exists(zkfinger10Path),
                    libusb0_exists = File.Exists(libusbPath),
                    is_initialized = _isInitialized,
                    init_return_code = _initRetCode,
                    init_return_name = GetErrorName(_initRetCode),
                    open_return_code = _openRetCode,
                    open_return_name = GetErrorName(_openRetCode),
                    device_count = _deviceCount,
                    device_opened = isOpened,
                    dev_handle = _devHandle.ToString(),
                    db_handle = _dbHandle.ToString(),
                    image_width = _imgWidth,
                    image_height = _imgHeight,
                    last_error_code = _lastErrorCode,
                    last_error_name = GetErrorName(_lastErrorCode),
                    last_error_message = _lastErrorMessage,
                    connected = isOpened && _devHandle != IntPtr.Zero
                };
            }
        }
    }
}

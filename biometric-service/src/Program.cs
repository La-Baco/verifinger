using System;
using System.IO;
using System.Runtime.InteropServices;

namespace BiometricService
{
    class Program
    {
        [DllImport("kernel32.dll", SetLastError = true, CharSet = CharSet.Auto)]
        private static extern bool SetDllDirectory(string lpPathName);

        static void Main(string[] args)
        {
            Console.Title = "ZKTeco ZK4500 Biometric Microservice";
            Console.WriteLine("==================================================");
            Console.WriteLine("  ZKTeco ZK4500 Biometric Microservice v1.2       ");
            Console.WriteLine("  Sistem Presensi Sekolah (Self-Contained x64)    ");
            Console.WriteLine("==================================================");

            string baseDir = AppDomain.CurrentDomain.BaseDirectory;
            string arch = Environment.Is64BitProcess ? "x64" : "x86";
            Console.WriteLine("[Biometric Service] Process Architecture: " + arch);
            Console.WriteLine("[Biometric Service] Base Directory: " + baseDir);
            Console.WriteLine("[Biometric Service] CLR Runtime: .NET " + Environment.Version);

            try
            {
                bool dllDirSet = SetDllDirectory(baseDir);
                Console.WriteLine("[Biometric Service] SetDllDirectory: " + (dllDirSet ? "SUCCESS" : "FAILED"));
            }
            catch (Exception ex)
            {
                Console.WriteLine("[Biometric Service] Warning: SetDllDirectory failed: " + ex.Message);
            }

            // Audit local native libraries
            string[] requiredDlls = new string[] {
                "libzkfp.dll",
                "ZKFPCap.dll",
                "zkfpslibLow.dll",
                "fpslib.dll",
                "zkfinger10.dll",
                "libusb0.dll"
            };
            foreach (string dll in requiredDlls)
            {
                string fullPath = Path.Combine(baseDir, dll);
                bool exists = File.Exists(fullPath);
                Console.WriteLine("[Biometric Service] Native Library " + dll + ": " + (exists ? "FOUND" : "MISSING"));
            }

            var deviceManager = new DeviceManager();
            deviceManager.Initialize();

            var engine = new FingerprintEngine(deviceManager);
            var server = new HttpServer("http://127.0.0.1:8088/", deviceManager, engine);

            Console.CancelKeyPress += (sender, eventArgs) =>
            {
                eventArgs.Cancel = true;
                Console.WriteLine("\n[Biometric Service] Menghentikan service...");
                server.Stop();
                Environment.Exit(0);
            };

            server.Start();
        }
    }
}


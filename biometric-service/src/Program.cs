using System;

namespace BiometricService
{
    class Program
    {
        static void Main(string[] args)
        {
            Console.Title = "ZKTeco ZK4500 Biometric Microservice";
            Console.WriteLine("==================================================");
            Console.WriteLine("  ZKTeco ZK4500 Biometric Microservice v1.0       ");
            Console.WriteLine("  Sistem Presensi Sekolah                         ");
            Console.WriteLine("==================================================");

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

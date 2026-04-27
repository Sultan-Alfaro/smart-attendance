<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Security-Policy" content="script-src 'self' 'unsafe-eval' 'unsafe-inline' https://cdn.tailwindcss.com;">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Attendance</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.tailwindcss.com"></script>
   <script src="{{ asset('js/face-api.min.js') }}"></script>
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen">

    <div class="bg-white p-6 rounded-3xl shadow-xl w-full max-w-sm">
        <div class="flex justify-between items-center mb-6">
            <div>
                <p class="text-sm text-gray-500">Good morning,</p>
                <h1 class="text-xl font-bold text-gray-800">Mahasiswa</h1>
            </div>
            <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center text-green-600 font-bold">
                M
            </div>
        </div>

        <div class="relative w-full h-64 bg-black rounded-2xl mb-4 overflow-hidden flex items-center justify-center border-2 border-gray-300 shadow-inner">
            <video id="video" class="absolute top-0 left-0 w-full h-full object-cover" autoplay muted playsinline></video>
            
            <canvas id="overlay" class="absolute top-0 left-0 w-full h-full z-10"></canvas>
            
            <p id="kamera-loading" class="text-white text-sm font-semibold z-20 animate-pulse">Meminta akses kamera...</p>
        </div>

        <div class="bg-green-50 border border-green-200 rounded-xl p-3 flex items-center mb-6">
            <div class="bg-green-500 w-3 h-3 rounded-full mr-3 animate-pulse"></div>
            <div>
                <p class="text-xs text-gray-500 font-semibold">STATUS LOKASI</p>
                <p class="text-sm font-bold text-green-700" id="location-text">Menunggu koordinat...</p>
            </div>
        </div>

       <button onclick="getLocationAndSubmit()" id="btn-absen" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded-full transition duration-300 shadow-lg shadow-green-200 mb-3">
    Cek Lokasi & Absen
</button>

<button onclick="registerFace()" id="btn-register" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-full transition duration-300 shadow-lg shadow-blue-200">
    Daftarkan Wajah Saya
</button>
        
        <p id="result-message" class="text-center text-sm font-semibold mt-4"></p>
    </div>

    <script>
        const video = document.getElementById('video');
        const loadingText = document.getElementById('kamera-loading');
        const btnAbsen = document.getElementById('btn-absen');
        let isModelLoaded = false;

        // 1. Muat Model AI dari server public
        Promise.all([
           faceapi.nets.tinyFaceDetector.loadFromUri('/models'),
            faceapi.nets.faceLandmark68Net.loadFromUri('/models'),
            faceapi.nets.faceRecognitionNet.loadFromUri('/models')
        ]).then(() => {
            isModelLoaded = true;
            startVideo(); // Nyalakan kamera kalau AI sudah siap
        }).catch(err => {
            loadingText.innerHTML = "Gagal memuat model AI ❌";
            console.error(err);
        });

        // 2. Fungsi Nyalakan Kamera
        function startVideo() {
            navigator.mediaDevices.getUserMedia({ video: { facingMode: "user" } })
                .then(stream => {
                    video.srcObject = stream;
                    loadingText.style.display = 'none';
                })
                .catch(err => {
                    loadingText.innerHTML = "Kamera tidak diizinkan ❌";
                });
        }

        // 3. Deteksi Wajah Real-time saat Video berjalan
        video.addEventListener('play', () => {
            const canvas = document.getElementById('overlay');
            const displaySize = { width: video.clientWidth, height: video.clientHeight };
            faceapi.matchDimensions(canvas, displaySize);

            setInterval(async () => {
                if (!isModelLoaded) return;

                // Scan wajah di video
                const detections = await faceapi.detectAllFaces(video, new faceapi.TinyFaceDetectorOptions()).withFaceLandmarks().withFaceDescriptors();
                
                // Bersihkan canvas dan gambar kotak hijau baru mengikuti wajah
                const resizedDetections = faceapi.resizeResults(detections, displaySize);
                canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
                faceapi.draw.drawDetections(canvas, resizedDetections);
            }, 100); // Scan setiap 100 milidetik
        });

       // Fungsi baru: Scan wajah dulu, baru ambil GPS
    async function getLocationAndSubmit() {
        if (!isModelLoaded) return alert("Tunggu sampai AI siap!");

        const btnAbsen = document.getElementById('btn-absen');
        const statusText = document.getElementById('location-text');

        btnAbsen.innerHTML = "Men-scan Wajah...";
        btnAbsen.disabled = true;

        // 1. Ambil sidik jari wajah saat tombol diklik
        const detection = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions())
                                       .withFaceLandmarks()
                                       .withFaceDescriptor();

        if (!detection) {
            alert("Wajah tidak terdeteksi! Pastikan wajah ada di dalam kotak biru.");
            btnAbsen.innerHTML = "Cek Lokasi & Absen";
            btnAbsen.disabled = false;
            return;
        }

        // Ubah format data wajah supaya bisa dikirim ke Laravel
        const faceData = Array.from(detection.descriptor);

        btnAbsen.innerHTML = "Mencari Lokasi...";

        // 2. Ambil Lokasi GPS
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    // Kalau GPS dapat, langsung kirim GPS dan Data Wajah ke API
                    sendDataToApi(position, faceData);
                },
                (error) => {
                    statusText.innerHTML = "Izin lokasi ditolak.";
                    btnAbsen.innerHTML = "Cek Lokasi & Absen";
                    btnAbsen.disabled = false;
                }
            );
        } else {
            statusText.innerHTML = "GPS tidak didukung.";
            btnAbsen.innerHTML = "Coba Lagi";
            btnAbsen.disabled = false;
        }
    }

    // Fungsi pengirim data yang sudah membawa faceData
    function sendDataToApi(position, faceData) {
        const latitude = position.coords.latitude;
        const longitude = position.coords.longitude;
        const btnAbsen = document.getElementById('btn-absen');
        
        document.getElementById('location-text').innerHTML = `Lat: ${latitude.toFixed(4)}, Lon: ${longitude.toFixed(4)}`;
        btnAbsen.innerHTML = "Memverifikasi...";

        fetch('/api/absen', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                user_id: 1, 
                latitude: latitude,
                longitude: longitude,
                face_descriptor: faceData // Data wajah dijamin masuk ke sini!
            })
        })
        .then(response => response.json())
        .then(data => {
            const resultMsg = document.getElementById('result-message');
            if(data.status === 'success') {
                resultMsg.className = "text-center text-sm font-semibold mt-4 text-green-600";
                resultMsg.innerHTML = `✅ ${data.message}`;
            } else {
                resultMsg.className = "text-center text-sm font-semibold mt-4 text-red-600";
                resultMsg.innerHTML = `❌ ${data.message}`;
            }
            btnAbsen.innerHTML = "Cek Lokasi & Absen";
            btnAbsen.disabled = false;
        })
        .catch(error => {
            console.error('Error API:', error);
            btnAbsen.innerHTML = "Gagal Absen";
            btnAbsen.disabled = false;
        });
    }

        function showError(error) {
            document.getElementById('location-text').innerHTML = "Izin lokasi ditolak.";
            btnAbsen.innerHTML = "Coba Lagi";
            btnAbsen.disabled = false;
        }

        async function registerFace() {
    if (!isModelLoaded) return alert("Tunggu sampai AI siap!");

    const btnReg = document.getElementById('btn-register');
    btnReg.innerHTML = "Menganalisis Wajah...";
    btnReg.disabled = true;

    // 1. Ambil deteksi wajah beserta descriptor-nya
    const detection = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions())
                                   .withFaceLandmarks()
                                   .withFaceDescriptor();

    if (!detection) {
        alert("Wajah tidak terdeteksi! Pastikan wajah terlihat jelas di kamera.");
        btnReg.innerHTML = "Daftarkan Wajah Saya";
        btnReg.disabled = false;
        return;
    }

    // 2. Kirim descriptor (deretan angka) ke API Laravel
    fetch('/api/register-face', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            user_id: 1, 
            face_descriptor: Array.from(detection.descriptor) // Ubah Float32Array ke Array biasa
        })
    })
    .then(response => response.json())
    .then(data => {
        alert(data.message);
        btnReg.innerHTML = "Wajah Terdaftar ✅";
        console.log("Descriptor disimpan:", detection.descriptor);
    })
    .catch(error => {
        console.error('Error:', error);
        btnReg.innerHTML = "Daftar Gagal";
        btnReg.disabled = false;
    });
}
    </script>
</body>
</html>
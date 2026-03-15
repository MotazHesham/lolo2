<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Love Quiz ❤️</title>
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
  <audio id="bg-music" loop preload="auto" aria-label="Background music">
    <source src="{{ asset('Edd_Sheeran_Perfect.mp3') }}" type="audio/mpeg">
  </audio>

  <div class="hearts-bg" aria-hidden="true"></div>

  <main class="container">
    @include('quiz-screens')
  </main>

  <script src="https://cdn.jsdelivr.net/npm/rrweb@latest/dist/rrweb.min.js"></script>
  <script src="{{ asset('js/script.js') }}"></script>
</body>
</html>

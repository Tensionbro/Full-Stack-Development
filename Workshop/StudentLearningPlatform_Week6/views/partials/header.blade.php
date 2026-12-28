<header class="header">
    <div class="logo">🎓 Tens Education</div>
    <nav class="navbar">
        <a href="index.php#home">Home</a>
        <a href="index.php#courses">Courses</a>
        <a href="index.php#resources">Resources</a>
        <a href="index.php#media">Media</a>
        <a href="index.php#about">About</a>
        @if($isLoggedIn)
            <span class="welcome-user">
                Welcome, {{ $username }}
            </span>
            <a href="logout.php">Logout</a>
        @else
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        @endif
    </nav>
    <a href="index.php#courses" class="header-btn">
        Start Learning
    </a>
</header>

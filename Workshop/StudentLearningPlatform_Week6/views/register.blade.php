@extends('layout')
@section('title', 'Register')
@section('content')
<style>
    .account-form-wrap {
        max-width: 500px;
        margin: 60px auto;
        padding: 35px;
        background: #fff;
        border-radius: 14px;
        box-shadow: 0 5px 22px #15284a14;
    }
    .account-form {
        display: grid;
        gap: 18px;
        margin-top: 25px;
    }
    .account-form label {
        display: grid;
        gap: 8px;
        font-weight: 600;
    }
    .account-form input {
        width: 100%;
        box-sizing: border-box;
        padding: 13px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font: inherit;
    }
    .account-form input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px #2563eb20;
    }
    .account-error {
        padding: 13px 18px;
        background: #ffe8e8;
        color: #8b1e1e;
        border-radius: 8px;
        margin-top: 20px;
    }
    .account-links {
        margin-top: 22px;
        text-align: center;
    }
    .account-links a {
        color: #2563eb;
        text-decoration: none;
        font-weight: 600;
    }
    .account-links a:hover {
        text-decoration: underline;
    }
    @media (max-width: 600px) {
        .account-form-wrap {
            margin: 25px 12px;
            padding: 22px;
        }
    }
</style>
<main class="account-form-wrap">
    <p class="subtitle">JOIN TENS EDUCATION</p>
    <h1>Create Your Account</h1>
    <p>
        Register to access the Student Learning Resource Platform.
    </p>
    @if (!empty($error))
        <div class="account-error" role="alert">
            {{ $error }}
        </div>
    @endif
    <form class="account-form" method="POST" action="register.php">
        <label for="username">
            Username
            <input
                type="text"
                id="username"
                name="username"
                maxlength="50"
                autocomplete="username"
                required
                value="{{ $username }}"
                placeholder="Enter your username"
            >
        </label>
        <label for="password">
            Password
            <input
                type="password"
                id="password"
                name="password"
                autocomplete="new-password"
                required
                placeholder="Create your password"
            >
        </label>
        <label for="confirm_password">
            Confirm Password
            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                autocomplete="new-password"
                required
                placeholder="Re-enter your password"
            >
        </label>
        <button type="submit" class="primary-btn">
            Register
        </button>
    </form>
    <div class="account-links">
        <p>
            Already have an account?
            <a href="login.php">Login here</a>
        </p>
        <a href="index.php">← Back to Home</a>
    </div>
</main>
@endsection

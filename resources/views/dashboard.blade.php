
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | EL MANASSA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f1f5f9;
            font-family: Arial, sans-serif;
        }

        .navbar {
            background: #172554;
        }

        .brand {
            color: white;
            font-size: 23px;
            font-weight: bold;
        }

        .welcome-card {
            background: linear-gradient(135deg, #172554, #2563eb);
            color: white;
            padding: 40px;
            border-radius: 18px;
        }

        .dashboard-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,.05);
            height: 100%;
        }

        .dashboard-card h5 {
            color: #1d4ed8;
            font-weight: bold;
        }
    </style>
</head>

<body>

<nav class="navbar navbar-dark">
    <div class="container">
        <span class="brand">EL MANASSA</span>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button class="btn btn-outline-light" type="submit">
                Logout
            </button>
        </form>
    </div>
</nav>

<div class="container py-5">

    <div class="welcome-card mb-4">
        <h2>Welcome, {{ auth()->user()->name }}!</h2>
        <p class="mb-0">
            Welcome to EL MANASSA Learning Management System.
        </p>
    </div>

    <div class="row g-4">

        <div class="col-md-4">
            <div class="dashboard-card">
                <h5>My Courses</h5>
                <p>Explore and manage your learning courses.</p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="dashboard-card">
                <h5>Notifications</h5>
                <p>Check your latest notifications.</p>
                <a href="{{ route('notifications.index') }}" class="btn btn-primary">
                    View Notifications
                </a>
            </div>
        </div>

        <div class="col-md-4">
            <div class="dashboard-card">
                <h5>My Profile</h5>
                <p>{{ auth()->user()->email }}</p>
                <p>Account Type: {{ ucfirst(auth()->user()->role) }}</p>
            </div>
        </div>

    </div>

</div>

</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link href="https://fonts.googleapis.com/css?family=Inter:400,500,600,700&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            font-family: 'Inter', Arial, sans-serif;
            background: #e9edc9;
        }
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 260px;
            background: #6a994e;
            color: #fff;
            display: flex;
            flex-direction: column;
            padding: 0;
        }
        .sidebar-header {
            background: #386641;
            padding: 24px 20px;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: 1px;
        }
        .sidebar-menu {
            flex: 1;
            padding: 20px 0;
        }
        .sidebar-menu ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar-menu li {
            padding: 14px 32px;
            font-size: 16px;
            cursor: pointer;
            border-left: 4px solid transparent;
            transition: background 0.2s, border-color 0.2s;
        }
        .sidebar-menu li.active, .sidebar-menu li:hover {
            background: #f8f6f2;
            color: #386641;
            border-left: 4px solid #a7c957;
        }
        .sidebar-menu .badge {
            background: #e64980;
            color: #fff;
            border-radius: 12px;
            padding: 2px 8px;
            font-size: 12px;
            margin-left: 8px;
        }
        .sidebar-footer {
            padding: 18px 32px;
            font-size: 14px;
            color: #b7b7a4;
        }
        .main-panel {
            flex: 1;
            padding: 32px;
            background: #e9edc9;
        }
        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 32px;
        }
        .topbar .breadcrumbs {
            color: #6b705c;
            font-size: 15px;
        }
        .topbar .search {
            flex: 1;
            margin: 0 32px;
        }
        .topbar .search input {
            width: 220px;
            padding: 8px 12px;
            border-radius: 6px;
            border: 1px solid #b7b7a4;
            font-size: 15px;
        }
        .topbar .user {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .topbar .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #a7c957;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: #fff;
            font-weight: 700;
        }
        .topbar .user-info {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }
        .topbar .user-info .name {
            font-weight: 600;
            color: #386641;
        }
        .topbar .user-info .role {
            font-size: 13px;
            color: #6b705c;
        }
        .topbar .user-actions {
            display: flex;
            gap: 12px;
        }
        .topbar .user-actions button {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 18px;
            color: #386641;
        }
        .widgets {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 24px;
            margin-bottom: 24px;
        }
        .widget {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 8px #dbe7dd33;
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .widget-title {
            font-size: 15px;
            color: #6b705c;
            font-weight: 500;
        }
        .widget-value {
            font-size: 28px;
            font-weight: 700;
            color: #386641;
        }
        .widget-icon {
            font-size: 28px;
            color: #a7c957;
        }
        .widget-pink {
            background: #e64980;
            color: #fff;
        }
        .widget-pink .widget-title, .widget-pink .widget-value {
            color: #fff;
        }
        .widget-green {
            background: #6a994e;
            color: #fff;
        }
        .widget-green .widget-title, .widget-green .widget-value {
            color: #fff;
        }
        .dashboard-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
        }
        .dashboard-left {
            display: grid;
            grid-template-rows: 1fr 1fr;
            gap: 24px;
        }
        .dashboard-right {
            display: grid;
            grid-template-rows: 1fr 1fr;
            gap: 24px;
        }
        .card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 8px #dbe7dd33;
            padding: 24px;
        }
        .card-title {
            font-size: 16px;
            font-weight: 600;
            color: #386641;
            margin-bottom: 12px;
        }
        .chart {
            width: 100%;
            height: 180px;
            background: #f8f6f2;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #b7b7a4;
            font-size: 18px;
        }
        .calendar {
            width: 100%;
            background: #f8f6f2;
            border-radius: 8px;
            padding: 12px;
            color: #386641;
            font-size: 15px;
        }
        .datatable {
            width: 100%;
            background: #f8f6f2;
            border-radius: 8px;
            padding: 12px;
            color: #386641;
            font-size: 15px;
        }
        .btn {
            background: #a7c957;
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 8px 18px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 12px;
        }
        .btn-pink {
            background: #e64980;
        }
        .btn-green {
            background: #6a994e;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">SMART WEB APP</div>
            <div class="sidebar-menu">
                <ul>
                    <li class="active">Dashboard</li>
                    <li>Dashboard-1</li>
                    <li>Dashboard-2</li>
                    <li>Messages <span class="badge">4</span></li>
                    <li>Statistics</li>
                    <li>Calendar</li>
                    <li>Workflow</li>
                    <li>Security</li>
                    <li>Settings</li>
                    <li>Help</li>
                </ul>
            </div>
            <div class="sidebar-footer">&copy; 2025 Smart Web App</div>
        </div>
        <div class="main-panel">
            <div class="topbar">
                <div class="breadcrumbs">Home &gt; Dashboard</div>
                <div class="search"><input type="text" placeholder="Search..."></div>
                <div class="user">
                    <div class="user-avatar">JD</div>
                    <div class="user-info">
                        <span class="name">John Doe</span>
                        <span class="role">Admin</span>
                    </div>
                    <div class="user-actions">
                        <button title="Mail">&#9993;</button>
                        <button title="Notifications">&#128276;</button>
                        <button title="Logout">&#10004;</button>
                    </div>
                </div>
            </div>
            <div class="widgets">
                <div class="widget widget-green">
                    <span class="widget-title">Total Traffic</span>
                    <span class="widget-value">2,586,364</span>
                    <span class="widget-icon">&#8599;</span>
                </div>
                <div class="widget widget-pink">
                    <span class="widget-title">Subscribers</span>
                    <span class="widget-value">2,586,364</span>
                    <span class="widget-icon">&#128101;</span>
                </div>
                <div class="widget">
                    <span class="widget-title">Activity</span>
                    <span style="font-size:13px;color:#6b705c;">Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod.</span>
                    <div style="margin-top:8px;height:6px;width:100%;background:#e9edc9;border-radius:3px;">
                        <div style="width:60%;height:100%;background:#a7c957;border-radius:3px;"></div>
                    </div>
                </div>
                <div class="widget">
                    <span class="widget-title">Chart</span>
                    <div class="chart">67%</div>
                    <button class="btn btn-pink">View More</button>
                </div>
            </div>
            <div class="dashboard-content">
                <div class="dashboard-left">
                    <div class="card">
                        <div class="card-title">Statistics</div>
                        <div class="chart">[Chart Placeholder]</div>
                    </div>
                    <div class="card">
                        <div class="card-title">Calendar</div>
                        <div class="calendar">[Calendar Placeholder]</div>
                        <button class="btn">View More</button>
                    </div>
                </div>
                <div class="dashboard-right">
                    <div class="card">
                        <div class="card-title">Data Table</div>
                        <div class="datatable">
                            <table style="width:100%;font-size:14px;">
                                <tr style="color:#6b705c;font-weight:600;"><th>Title</th><th>Category</th><th>Date</th><th>Status</th></tr>
                                <tr><td>Lorem ipsum dolor sit amet.</td><td>Lorem</td><td>25/07/2025</td><td>&#10004;</td></tr>
                                <tr><td>Lorem ipsum dolor sit amet.</td><td>Lorem</td><td>25/07/2025</td><td>&#10004;</td></tr>
                                <tr><td>Lorem ipsum dolor sit amet.</td><td>Lorem</td><td>25/07/2025</td><td>&#10004;</td></tr>
                                <tr><td>Lorem ipsum dolor sit amet.</td><td>Lorem</td><td>25/07/2025</td><td>&#10004;</td></tr>
                            </table>
                        </div>
                        <button class="btn btn-pink">Show All</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

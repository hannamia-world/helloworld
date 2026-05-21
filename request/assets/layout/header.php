
    <meta charset="UTF-8" />
    <link rel="icon" type="image/svg+xml" href="img/logo_denr.png" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <?php include "assets/css/style.php"?>
    <title>DENR9 IIS - GSRS</title>
    <style>
        .access-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
            color: white;
        }
        .admin-badge { background: #ff6b6b; }
        .division-badge { background: #4a9dae; }
        .card { position: relative; }
    </style>

    <body>
        <header class="header">
            <div class="header-container">
                <div class="logo">
                    <div class="logo-circle">
                        <img src="img//logo_denr.png" height="50" width="50">
                    </div>
                    <span class="logo-text">DENR9 IIS</span>
                </div>

                <div class="menu-toggle" id="menuToggle">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>

                <nav class="nav" id="navMenu">
                    <a href="../../menu.php" class="nav-link">HOME</a>
                    <a href="../tops/index.php" class="nav-link">TRAVEL ORDER</a>
                    <a href="#" class="nav-link">PAYROLL</a>
                    <a href="#" class="nav-link">SPICS</a>
                    <a href="#" class="nav-link">PROCUREMENT</a>
                    <a href="#" class="nav-link dropdown">CENRO <span class="arrow">▼</span></a>
                    <a href="#" class="nav-link dropdown">ICT <span class="arrow">▼</span></a>
                </nav>
                
                <!-- Show user info from main system -->
                <div class="user-icon" style="display: flex; align-items: center; gap: 10px; color: white;">
                    <span style="font-size: 14px;">
                        <?php echo htmlspecialchars($fullname); ?>
                        <?php if ($is_admin): ?><span style="color: #ff6b6b;"></span>
                        <?php elseif ($is_division): ?><span style="color: #4a9dae;"></span>
                        <?php endif; ?>
                    </span>
                    <svg width="32" height="32" viewBox="0 0 32 32">
                        <circle cx="16" cy="16" r="15" fill="white" />
                        <circle cx="16" cy="12" r="5" fill="#5a9fae" />
                        <path d="M5 28 Q5 20 16 20 T27 28" fill="#5a9fae" />
                    </svg>
                </div>
            </div>
        </header>

        

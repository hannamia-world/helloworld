<!-- Sidebar -->

                <a href="req-dash.php">Dashboard</a>
                <a href="req-main.php">Building Maintenance</a>
                <a href="req-gts.php">Government Transport Scheduler</a>
                
                <?php if ($is_admin || $is_division): ?>
                <h2>Other</h2>
                    
                    <?php if ($is_admin): ?>
                    <a href="req-main-up.php">Building Services Request</a>
                    <?php endif; ?>
                
                    <?php if ($is_admin): ?>
                    <a href="req-gts-up.php">Government Vehicle Request</a>
                    <?php endif; ?>
                    
                    <?php if ($is_division): ?>
                    <a href="req-gts-div.php" style="padding-left: 30px;">Division Approval Request</a>
                    <?php endif; ?>
                    
                <?php endif; ?>
            </div>
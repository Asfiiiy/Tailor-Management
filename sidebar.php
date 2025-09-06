<?php
// sidebar.php
?>
<nav>
    <div class="logo-name">
        <div class="logo-image">
            <!-- Replace 'images/logo.png' with your actual logo path -->
            <img src="images/tailer 2.png" alt="Logo">
        </div>
        <span class="logo_name"><?php echo htmlspecialchars($store_name); ?></span>
    </div>
    <div class="menu-items">
        <ul class="nav-links">
            <li><a href="dashboard.php">
                <i class="uil uil-estate"></i>
                <span class="link-name">Dashboard</span>
            </a></li>
            <li><a href="product.php">
                <i class="uil uil-box"></i>
                <span class="link-name">Products</span>
            </a></li>
            <li><a href="inventory.php">
                <i class="uil uil-chart"></i>
                <span class="link-name">Inventory</span>
            </a></li>
            <li><a href="sale_manage.php">
                <i class="uil uil-chart-pie"></i>
                <span class="link-name">Sales Admin</span>
            </a></li>
            <li><a href="sale.php">
                <i class="uil uil-money-insert"></i>
                <span class="link-name">Sales</span>
            </a></li>

            <li><a href="tail.php">
                <i class="uil uil-money-insert"></i>
                <span class="tail.php">Tailer</span>
            </a></li>
        </ul>
        
        <ul class="logout-mode">
            <li><a href="logout.php">
                <i class="uil uil-signout"></i>
                <span class="link-name">Logout</span>
            </a></li>
            <li class="mode">
                <a href="#">
                    <i class="uil uil-moon"></i>
                    <span class="link-name">Dark Mode</span>
                </a>
                <div class="mode-toggle">
                    <span class="switch"></span>
                </div>
            </li>
        </ul>
    </div>
</nav>

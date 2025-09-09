<style>
    /* Top Header */
    .top-header {
        width: 100%;
        background: #00205b;
        /* Darker blue for admin */
        color: white;
        padding: 15px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        z-index: 1000;
    }

    .top-header .logo-image {
        width: 100px;
        height: auto;
        margin-left: 30px;
    }

    .serene-title {
        font-size: 24px;
        color: #ffffff;
        margin-left: 10px;
    }

    .admin-badge {
        background-color: #f29900;
        color: white;
        padding: 3px 10px;
        border-radius: 15px;
        font-size: 14px;
        margin-left: 10px;
    }

    /* Profile Section */
    .profile-section {
        position: relative;
        display: flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
    }

    .profile-image {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        object-fit: cover;
        border: 1px solid #ccc;
        image-rendering: auto;
        display: block;
    }

    .profile-name {
        font-size: 18px;
        color: white;
    }

    .dropdown-menu {
        display: none;
        position: absolute;
        top: 50px;
        right: 0;
        background-color: #ffffff;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        border-radius: 8px;
        overflow: hidden;
        z-index: 1001;
        width: 160px;
    }

    .logo-image-serene {
        width: 100px;
        height: auto;
        margin-left: 10px;
        margin-top: -5px;
    }

    .dropdown-menu a {
        text-decoration: none;
        color: #333;
        padding: 10px 15px;
        display: block;
        font-size: 16px;
        transition: background-color 0.2s ease;
    }

    .dropdown-menu a:hover {
        background-color: #e0f4f7;
        color: #006f80;
    }

    /* Menu Toggle */
    #menuToggle {
        margin-left: 15px;
        background: none;
        border: none;
        color: white;
        font-size: 20px;
        cursor: pointer;
    }
</style>

<!-- Top Header -->
<div class="top-header">
    <div style="display: flex; align-items: center;">
        <button id="menuToggle">☰</button>
        <a href="admin_dashboard.php">
            <img src="images/uniklLogo.png" alt="UniKL Logo" class="logo-image">
        </a>
        <img src="images/SEAARENE.png" alt="SEAARENE Logo" class="logo-image-serene">

        <span class="admin-badge">Admin Portal</span>
    </div>

    <!-- Profile Section with Dropdown -->
    <div class="profile-section" id="profileSection">
        <img src="<?php echo htmlspecialchars($profile_picture); ?>" alt="Admin Profile" class="profile-image">
        <span class="profile-name"><?php echo htmlspecialchars($admin_name); ?></span>
        <div class="dropdown-menu" id="dropdownMenu">
            <!-- <a href="admin_profile.php">Admin Profile</a> -->
            <a href="admin_account.php">Settings</a>
        </div>
    </div>
</div>
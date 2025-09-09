    </div><!-- End of main-content -->
</div><!-- End of admin-container -->

<script>
    // Handle sidebar toggle
    const menuToggle = document.getElementById("menuToggle");
    const sidebar = document.getElementById("sidebar");
    const mainContent = document.getElementById("mainContent");
    const profileSection = document.getElementById("profileSection");
    const dropdownMenu = document.getElementById("dropdownMenu");

    // Toggle sidebar visibility and adjust content margin
    menuToggle.addEventListener("click", () => {
        sidebar.classList.toggle("hidden");
        mainContent.classList.toggle("expanded");
    });

    // Handle profile dropdown
    profileSection.addEventListener("click", (e) => {
        e.stopPropagation();
        dropdownMenu.style.display = dropdownMenu.style.display === "block" ? "none" : "block";
    });

    // Close dropdown when clicking elsewhere
    window.addEventListener("click", () => {
        dropdownMenu.style.display = "none";
    });
</script>
</body>
</html>



function showSection(sectionName, clickedLink) {
  s
  document.querySelectorAll(".section").forEach(function (s) {
    s.classList.add("hidden");
  });


  const target = document.getElementById("section-" + sectionName);
  if (target) target.classList.remove("hidden");


  document.querySelectorAll(".nav-item").forEach(function (item) {
    item.classList.remove("active");
  });

 
  if (clickedLink) clickedLink.classList.add("active");

 
  const titles = {
    dashboard: "Dashboard",
    users: "Manage Users",
    listings: "Manage Listings",
    categories: "Categories",
    orders: "Orders",
    admins: "Admin Accounts",
  };
  document.getElementById("topbar-title").textContent =
    titles[sectionName] || "Dashboard";

 
  if (window.innerWidth <= 700) closeSidebar();


  event.preventDefault();
}

function toggleSidebar() {
  document.getElementById("sidebar").classList.toggle("open");
}

function closeSidebar() {
  document.getElementById("sidebar").classList.remove("open");
}

document.addEventListener("DOMContentLoaded", function () {
 
  document.querySelectorAll("form[onsubmit]").forEach(function (form) {
    
  });

  document.querySelectorAll(".section form").forEach(function (form) {
    form.addEventListener("submit", function (e) {
      
      if (
        !form.action ||
        form.action.includes("admin.php") ||
        form.method === "post"
      ) {
        return true;
      }
    });
  });
});

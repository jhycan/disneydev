const body = document.body;
const savedTheme = localStorage.getItem("theme");
if (savedTheme === "dark") body.classList.add("dark");

const themeBtn = document.getElementById("theme-toggle");
if (themeBtn) {
    themeBtn.addEventListener("click", () => {
        body.classList.toggle("dark");
        localStorage.setItem("theme", body.classList.contains("dark") ? "dark" : "light");
    });
}

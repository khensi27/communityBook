

const password = document.getElementById("password");
const confirmPassword = document.getElementById("confirm_password");
const matchMessage = document.getElementById("match-message");


confirmPassword.addEventListener("input", function () {
  if (confirmPassword.value === "") {
   
    matchMessage.textContent = "";
    matchMessage.className = "hint";
  } else if (password.value === confirmPassword.value) {
   
    matchMessage.textContent = "✅ Passwords match";
    matchMessage.className = "hint match";
  } else {
   
    matchMessage.textContent = "❌ Passwords do not match";
    matchMessage.className = "hint no-match";
  }
});

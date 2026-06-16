
function changeImage(clickedThumb, emoji) {
 
  const mainImage = document.getElementById("main-image");
  mainImage.textContent = emoji;

  
  const allThumbs = document.querySelectorAll(".thumb");
  allThumbs.forEach(function (thumb) {
    thumb.classList.remove("active");
  });


  clickedThumb.classList.add("active");
}

const cartBtn = document.getElementById("cart-btn");

cartBtn.addEventListener("click", function () {

  cartBtn.textContent = "✅ Added to Cart";
  cartBtn.classList.add("added");
  cartBtn.disabled = true; 

  
  setTimeout(function () {
    cartBtn.textContent = "🛒 Add to Cart";
    cartBtn.classList.remove("added");
    cartBtn.disabled = false;
  }, 3000);
});


const messageForm = document.querySelector(".message-form");
const sendBtn = document.querySelector(".btn-send");

messageForm.addEventListener("submit", function (e) {

  e.preventDefault();

  const textarea = messageForm.querySelector("textarea");


  if (textarea.value.trim() === "") {
    textarea.style.borderColor = "#c0392b";
    return;
  }


  sendBtn.textContent = "✅ Message Sent!";
  sendBtn.style.backgroundColor = "#2e7d52";
  textarea.value = ""; 
  textarea.style.borderColor = "";

  
  setTimeout(function () {
    sendBtn.textContent = "Send Message";
    sendBtn.style.backgroundColor = "";
  }, 3000);
});



const slider = document.getElementById("max_price");
const priceLabel = document.getElementById("price-label");


slider.addEventListener("input", function () {
  priceLabel.textContent = slider.value;
});



const removeBtns = document.querySelectorAll(".remove-tag");

removeBtns.forEach(function (btn) {
  btn.addEventListener("click", function () {
   
    btn.closest(".filter-tag").remove();
  });
});

const cartBtns = document.querySelectorAll(".btn-cart");

cartBtns.forEach(function (btn) {
  btn.addEventListener("click", function () {
  
    btn.textContent = "✅ Added";
    btn.style.backgroundColor = "#1a3c5e";

    setTimeout(function () {
      btn.textContent = "+ Cart";
      btn.style.backgroundColor = "";
    }, 2000);
  });
});

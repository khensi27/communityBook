
const itemPrices = {
  "item-1": 180,
  "item-2": 250,
  "item-3": 75,
};


const activeItems = new Set(["item-1", "item-2", "item-3"]);


function removeItem(itemId) {
  const item = document.getElementById(itemId);


  item.classList.add("removing");

  
  setTimeout(function () {
    item.style.display = "none";

    activeItems.delete(itemId);

   
    updateTotal();

    
    if (activeItems.size === 0) {
      showEmptyState();
    }
  }, 300);
}


function updateTotal() {
  
  let total = 0;
  activeItems.forEach(function (id) {
    total += itemPrices[id];
  });

  
  document.getElementById("cart-total").textContent = "R" + total;

  const count = activeItems.size;
  document.getElementById("item-count").textContent =
    count + (count === 1 ? " item" : " items");
}

function showEmptyState() {
 
  document.getElementById("empty-cart").classList.add("visible");

  document.querySelector(".order-summary").style.display = "none";
}

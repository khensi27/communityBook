

const descriptionField = document.getElementById("description");
const charCountSpan = document.getElementById("char-count");
const charCountLabel = document.querySelector(".char-count");
const MAX_CHARS = 500;

descriptionField.addEventListener("input", function () {
  const length = descriptionField.value.length;
  charCountSpan.textContent = length;

 
  if (length >= MAX_CHARS - 50) {
    charCountLabel.classList.add("near-limit");
  } else {
    charCountLabel.classList.remove("near-limit");
  }
});


const uploadArea = document.getElementById("upload-area");
const fileInput = document.getElementById("images");
const previewArea = document.getElementById("image-preview");


uploadArea.addEventListener("click", function () {
  fileInput.click();
});

fileInput.addEventListener("change", function () {
  showPreviews(fileInput.files);
});


uploadArea.addEventListener("dragover", function (e) {
  e.preventDefault(); 
  uploadArea.classList.add("drag-over"); 
});

uploadArea.addEventListener("dragleave", function () {
  uploadArea.classList.remove("drag-over");
});


uploadArea.addEventListener("drop", function (e) {
  e.preventDefault();
  uploadArea.classList.remove("drag-over");
  showPreviews(e.dataTransfer.files); 
});


function showPreviews(files) {
  previewArea.innerHTML = ""; 


  const maxFiles = Math.min(files.length, 5);

  for (let i = 0; i < maxFiles; i++) {
    const file = files[i];

  s
    if (!file.type.startsWith("image/")) continue;

    const reader = new FileReader();

    reader.onload = function (e) {
     
      const wrapper = document.createElement("div");
      wrapper.classList.add("preview-thumb");

      
      const img = document.createElement("img");
      img.src = e.target.result;

      if (i === 0) {
        const badge = document.createElement("span");
        badge.classList.add("primary-badge");
        badge.textContent = "Primary";
        wrapper.appendChild(badge);
      }

      const removeBtn = document.createElement("button");
      removeBtn.classList.add("remove-img");
      removeBtn.textContent = "×";
      removeBtn.type = "button";

      
      removeBtn.addEventListener("click", function () {
        wrapper.remove();
      });

      wrapper.appendChild(img);
      wrapper.appendChild(removeBtn);
      previewArea.appendChild(wrapper);
    };

    reader.readAsDataURL(file);
  }
}

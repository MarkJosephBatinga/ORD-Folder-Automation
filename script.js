const form = document.getElementById('uploadForm');
const error = document.getElementById('error');
const fileList = document.getElementById('fileList');
const loading = document.getElementById('loading');
const fileInput = document.getElementById('fileInput');
const fileNameDisplay = document.getElementById('fileName');

// When file is chosen
fileInput.addEventListener('change', function () {
  const file = fileInput.files[0];
  if (file) {
    if (!file.name.endsWith('.zip')) {
      error.textContent = "Only ZIP files are allowed.";
      fileInput.value = ""; // reset
      return;
    }
    error.textContent = "";
    fileNameDisplay.textContent = "Selected: " + file.name;
  }
});

form.addEventListener('submit', async function(e) {
  e.preventDefault();
  error.textContent = "";
  fileList.innerHTML = "";

  const formData = new FormData(form);
  const file = formData.get('file');

  if (!file) {
    error.textContent = "Please select a ZIP file.";
    return;
  }

  // Show loading
  loading.classList.remove('hidden');

  try {
    const response = await fetch('upload.php', {
      method: 'POST',
      body: formData
    });
    const result = await response.json();

    if (result.error) {
      error.textContent = result.error;
    } else {
      result.files.forEach(f => {
        const li = document.createElement('li');
        li.textContent = f;
        fileList.appendChild(li);
      });
    }
  } catch (err) {
    error.textContent = "Upload failed. Try again.";
  } finally {
    // Hide loading
    loading.classList.add('hidden');
    // Reset file input for new upload
    fileInput.disabled = false;
    fileInput.value = "";
    fileNameDisplay.textContent = "";
  }
});

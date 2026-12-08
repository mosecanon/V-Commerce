document.addEventListener('DOMContentLoaded', () => {
  fetch('api/users/get_profile.php')
    .then(res => res.json())
    .then(data => {
      if (data.status === 'success') {
        const u = data.data;
        console.log('Profile image URL:', u.profile_image);
        document.querySelector('#userName').value = u.name || '';
        document.querySelector('#userEmail').value = u.email || '';
        document.querySelector('#userPhone').value = u.phone || '';
        document.querySelector('#userRole').textContent = u.role_name || '';
        document.querySelector('#profilePreview').src = u.profile_image || 'assets/img/default-user.png';
      }
    });
});

document.querySelector('#saveProfileBtn').addEventListener('click', () => {
  const form = document.querySelector('#profileForm');
  const formData = new FormData(form);

  fetch('api/users/update_profile.php', {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if (data.status === 'success') {
      showToast('Profile updated successfully!', 'success');
    } else {
      showToast('Error: ' + data.message, 'error');
    }
  });
});


const imageInput = document.getElementById('profileImageInput');
const previewImg = document.getElementById('profilePreview');

imageInput.addEventListener('change', function() {
  const file = this.files[0];
  if (!file) return;

  // Validate file type
  const validTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
  if (!validTypes.includes(file.type)) {
    showToast('Invalid file type! Please upload JPG or PNG.', 'error');
    this.value = '';
    return;
  }

  // Validate file size (2MB max)
  if (file.size > 2 * 1024 * 1024) {
    showToast('File too large! Maximum allowed size is 2MB.', 'error');
    this.value = '';
    return;
  }

  // Show preview
  const reader = new FileReader();
  reader.onload = e => {
    previewImg.src = e.target.result;
  };
  reader.readAsDataURL(file);
});

function resetProfileImage() {
  previewImg.src = 'assets/img/default-user.png';
  imageInput.value = '';
  showToast('Image reset to default.', 'info');
}

previewImg.addEventListener('click', () => imageInput.click());
previewImg.style.cursor = 'pointer';


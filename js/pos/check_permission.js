fetch('api/auth/check_permission.php?permission=pos_settings_access')
  .then(res => res.json())
  .then(data => {
    if (data.status === 'success' && data.granted) {
      document.querySelector('.nav-item-box[data-bs-title="POS Settings"]').classList.remove('d-none');
    } else {
      document.querySelector('.nav-item-box[data-bs-title="POS Settings"]').classList.add('d-none');
    }
  })
  .catch(err => console.error('Permission check failed:', err));

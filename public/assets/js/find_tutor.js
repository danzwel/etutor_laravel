/**
 * Find Tutor - AJAX Search & Filter
 */

let currentFilters = {
    search: '',
    subject: '',
    university: '',
    price: 200000,
    rating: 0,
    sort: 'rating'
};

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Load initial tutors
    loadTutors();
    
    // Search input with debounce
    const searchInput = document.getElementById('searchQuery');
    searchInput.addEventListener('input', debounce(function() {
        currentFilters.search = this.value;
        loadTutors();
    }, 500));
    
    // Filter changes
    document.getElementById('filterSubject').addEventListener('change', function() {
        currentFilters.subject = this.value;
        loadTutors();
    });
    
    document.getElementById('filterUniversity').addEventListener('change', function() {
        currentFilters.university = this.value;
        loadTutors();
    });
    
    document.getElementById('filterRating').addEventListener('change', function() {
        currentFilters.rating = parseFloat(this.value);
        loadTutors();
    });
    
    // Price slider
    const priceSlider = document.getElementById('filterPrice');
    const priceValue = document.getElementById('priceValue');
    
    priceSlider.addEventListener('input', function() {
        priceValue.textContent = formatRupiah(this.value);
    });
    
    priceSlider.addEventListener('change', function() {
        currentFilters.price = parseFloat(this.value);
        loadTutors();
    });
    
    // Sort changes
    document.getElementById('sortBy').addEventListener('change', function() {
        currentFilters.sort = this.value;
        loadTutors();
    });
});

// Load tutors with AJAX
async function loadTutors() {
    const loadingDiv = document.getElementById('loadingResults');
    const containerDiv = document.getElementById('tutorsContainer');
    const noResultsDiv = document.getElementById('noResults');
    const resultCount = document.getElementById('resultCount');
    
    // Show loading
    loadingDiv.style.display = 'block';
    containerDiv.innerHTML = '';
    noResultsDiv.style.display = 'none';
    
    try {
        // Build query string
        const params = new URLSearchParams({
            search: currentFilters.search,
            subject: currentFilters.subject,
            university: currentFilters.university,
            price: currentFilters.price,
            rating: currentFilters.rating,
            sort: currentFilters.sort
        });
        
        const response = await fetch(`../api/search_tutors.php?${params}`);
        const data = await response.json();
        
        loadingDiv.style.display = 'none';
        
        if(data.success && data.tutors.length > 0) {
            resultCount.textContent = data.count;
            renderTutors(data.tutors);
        } else {
            resultCount.textContent = 0;
            noResultsDiv.style.display = 'block';
        }
        
    } catch(error) {
        console.error('Error loading tutors:', error);
        loadingDiv.style.display = 'none';
        showToast('Gagal memuat data tutor', 'error');
    }
}

// Render tutors to grid
function renderTutors(tutors) {
    const container = document.getElementById('tutorsContainer');
    container.innerHTML = '';
    
    tutors.forEach(tutor => {
        const card = createTutorCard(tutor);
        container.appendChild(card);
    });
}

// Create tutor card element
function createTutorCard(tutor) {
    const card = document.createElement('div');
    card.className = 'card tutor-card fade-in';
    
    // Rating stars
    let stars = '';
    if(tutor.rating_avg > 0) {
        for(let i = 1; i <= 5; i++) {
            if(i <= Math.round(tutor.rating_avg)) {
                stars += '<i class="bi bi-star-fill"></i>';
            } else {
                stars += '<i class="bi bi-star"></i>';
            }
        }
    } else {
        stars = '<span class="text-muted small">Belum ada rating</span>';
    }
    
    // Subjects (max 3)
    const subjects = tutor.mata_pelajaran.slice(0, 3).join(' • ');
    
    card.innerHTML = `
        <img src="../assets/images/${tutor.foto}" class="card-img-top" alt="${tutor.nama_lengkap}">
        <span class="tutor-badge">
            <i class="bi bi-patch-check-fill"></i> Verified
        </span>
        <div class="card-body">
            <h6 class="card-title">${tutor.nama_lengkap}</h6>
            <p class="text-muted small mb-1">
                <i class="bi bi-mortarboard"></i> ${tutor.universitas}
            </p>
            <p class="text-muted small mb-2">
                <i class="bi bi-book"></i> ${tutor.jurusan}
            </p>
            <p class="mb-2 small">
                <strong>Mata Pelajaran:</strong><br>
                ${subjects}
            </p>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="rating-stars small">
                    ${stars}
                    ${tutor.rating_avg > 0 ? '<br><small>(' + tutor.rating_avg.toFixed(1) + ')</small>' : ''}
                </div>
                <div class="price-tag">
                    ${formatRupiah(tutor.harga_per_jam)}/jam
                </div>
            </div>
            <a href="../student/booking.php?tutor_id=${tutor.id}" class="btn btn-primary btn-sm w-100">
                <i class="bi bi-calendar-plus"></i> Booking Sekarang
            </a>
        </div>
    `;
    
    return card;
}

// Reset all filters
function resetFilters() {
    currentFilters = {
        search: '',
        subject: '',
        university: '',
        price: 200000,
        rating: 0,
        sort: 'rating'
    };
    
    document.getElementById('searchQuery').value = '';
    document.getElementById('filterSubject').value = '';
    document.getElementById('filterUniversity').value = '';
    document.getElementById('filterPrice').value = 200000;
    document.getElementById('priceValue').textContent = 'Rp 200.000';
    document.getElementById('filterRating').value = '0';
    document.getElementById('sortBy').value = 'rating';
    
    loadTutors();
}

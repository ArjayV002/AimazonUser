document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('product-search');
    const suggestionsBox = document.getElementById('search-suggestions');

    const allProductNames = [
        "Glock 17", "Beretta 92FS", "SIG Saucer P320", "CZ 75", "Heckler & Koch VP9", "Smith & Wesson M&P9", "Glock 19",
        "Smith & Wesson Model 686", "Coly Python", "Ruger LCR", "Colt Single Action Army", "Ruger GP100", "Taurus Model 66",
        "Smith & Wesson Model 629", "Remington 870", "Browning Auto-5", "Benelli M4", "Winchester 1300", "Mossberg 500",
        "Franchi SPAS-12", "Stoeger M3000", "AK-47", "FN SCAR", "M16", "AR-15", "Steyr AUG", "Ruger 10/22", "Remington 700",
        "Tear Gas", "M18 (Smoke grenade)", "M84 (Flashbang)", "40mm under-barrel grenade launcher", "Standalone 40 mm launcher",
        "Multi-launcher", "TASER X26P", "FN 303"
    ];

    const performSearch = (query) => {
        if (suggestionsBox) {
            suggestionsBox.style.display = 'none';
        }
        window.location.href = `index1.php?search=${encodeURIComponent(query.trim())}`;
    };

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            if (suggestionsBox) {
                suggestionsBox.innerHTML = '';
            }

            if (query.length === 0) {
                if (suggestionsBox) {
                    suggestionsBox.style.display = 'none';
                }
                return;
            }

            const filteredNames = allProductNames.filter(name =>
                name.toLowerCase().includes(query)
            ).slice(0, 5);

            if (filteredNames.length > 0) {
                filteredNames.forEach(name => {
                    const item = document.createElement('div');
                    item.classList.add('suggestion-item');
                    item.textContent = name;
                    item.addEventListener('click', () => {
                        searchInput.value = name;
                        performSearch(name);
                    });
                    if (suggestionsBox) {
                        suggestionsBox.appendChild(item);
                    }
                });
                if (suggestionsBox) {
                    suggestionsBox.style.display = 'block';
                }
            } else {
                if (suggestionsBox) {
                    suggestionsBox.style.display = 'none';
                }
            }
        });

        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (this.value.trim().length > 0) {
                    performSearch(this.value.trim());
                }
            }
        });

        document.addEventListener('click', (e) => {
            if (suggestionsBox && !suggestionsBox.contains(e.target) && e.target !== searchInput) {
                suggestionsBox.style.display = 'none';
            }
        });
    }
});
<header>
    <link rel="stylesheet" href="aimazon.css">
  <div class="container header-content">
    
    <div class="logo-container">
        <a href="..\AimazonLandingPage\AimazonLandingPage.php" class="logo-link">
            <img src="..\AimazonAdmin\aimlogo.png" alt="Aimazon Logo" class="logo">
        </a>
    </div>
    
    <div class="header-spacer"></div>

    <?php include 'nav.php'; ?>
    <aside>
        <nav>
            <ul>
                
                <a href="cart.php" class="nav-link">🛒 (<?php echo isset($cart_count) ? $cart_count : 0; ?>)</a>


            <div class="dropdown">
                <button class="dropbtn">☰</button>
                    <div class="dropdown-content">
                        <a href="#">Home</a>
                        <a href="profile.php">Profile</a>
                        <a href="#">About Us</a>
                        <a href="contactsuppot.php">Contact</a>
                        <a href="./logout.php">Logout</a>
            </div>
          </div>
            </ul>
        </nav>
    </aside>
  </div>
</header>
<style>

        
    header {
            background: linear-gradient(135deg, #2a4055);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
    .header-content {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    
    .logo-container {
        flex-shrink: 0; 
    }
    
    .logo-container .logo {
        width: 120px;
        height: auto;
    }

    .header-spacer {
        flex-grow: 1;
        min-width: 2rem; 
    }

    .header-content > nav {
        flex-grow: 0; 
        display: flex;
        align-items: center;
        margin-right: 1.5rem; 
    }

    .header-content aside {
        position: relative; 
        flex-shrink: 0;
        right: auto;
        display: flex;
        align-items: center;
        gap: 1rem;
        }

    .dropdown {
        position: relative;
        display: inline-block;
        }

    .dropbtn {
        padding: 10px 16px;
        font-size: 16px;
        border: none;
        cursor: pointer;
        border-radius: 5px;
        background-color: #2a4055;
        color: #ffffff;
        }

    .dropdown-content {
        display: none;
        position: absolute;
        right: 0;
        background-color: #f1f1f1;
        min-width: 160px;
        box-shadow: 0px 8px 16px rgba(0,0,0,0.2);
        z-index: 1;
        border-radius: 6px;
        overflow: hidden;
        }

    .dropdown-content a {
        color: black;
        padding: 12px 16px;
        text-decoration: none;
        display: block;
        }

    .dropdown-content a:hover {
        background-color: #ddd;
        }

    .dropdown:hover .dropdown-content {
        display: block;
        }

    .dropdown:hover .dropbtn {
        background-color: #696969;
        }
     
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('product-search');
    const suggestionsBox = document.getElementById('search-suggestions'); 
    
    const searchToggleBtn = document.getElementById('search-toggle-btn');
    const searchItem = document.querySelector('.search-item');

    if (!searchInput || !suggestionsBox || !searchToggleBtn || !searchItem) return;

    let debounceTimer;

    const fetchSuggestions = () => {
        clearTimeout(debounceTimer);
        
        debounceTimer = setTimeout(() => {
            const query = searchInput.value.trim();

            if (query.length < 2) { 
                suggestionsBox.style.display = 'none';
                return;
            }

            fetch('search_suggestions.php?query=' + encodeURIComponent(query)) 
                .then(response => response.json())
                .then(data => {
                    suggestionsBox.innerHTML = '';
                    if (data.length > 0) {
                        data.forEach(productName => {
                            const item = document.createElement('div');
                            item.classList.add('suggestion-item');
                            item.textContent = productName;

                            item.addEventListener('click', function() {
                                searchInput.value = productName;
                                suggestionsBox.style.display = 'none';
                                window.location.href = 'index1.php?search=' + encodeURIComponent(productName); 
                            });

                            suggestionsBox.appendChild(item);
                        });
                        suggestionsBox.style.display = 'block';
                    } else {
                        suggestionsBox.style.display = 'none';
                    }
                })
                .catch(error => {
                    console.error('Error fetching suggestions:', error);
                    suggestionsBox.style.display = 'none';
                });
        }, 300);
    };

    searchInput.addEventListener('input', fetchSuggestions);

    searchInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const query = this.value.trim();
            if (query.length > 0) {

                window.location.href = `index1.php?search=${encodeURIComponent(query)}`;
            }
        }
    });

    document.addEventListener('click', function(event) {
        if (!event.target.closest('.search-container')) {
            suggestionsBox.style.display = 'none';
            searchItem.classList.remove('active');
        }
    });

    searchToggleBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        searchItem.classList.toggle('active');
        if (searchItem.classList.contains('active')) {
            setTimeout(() => searchInput.focus(), 100); 
        } else {
            suggestionsBox.style.display = 'none'; 
        }
    });
});
</script>
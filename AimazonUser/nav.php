<nav>
    <ul>
        <?php 
        $current_page = basename($_SERVER['PHP_SELF']);
        if ($current_page !== 'cart.php') {
        ?>
            <li class="search-item" id="search-list-item">
                <div class="search-container">
                    <button type="button" id="search-toggle-btn" aria-label="Toggle Search" class="search-toggle-icon">
                        &#128269;
                    </button>
                    <form action="index1.php" method="GET" style="margin: 0;"> 
                        <div class="search-input-group">
                            <input type="text" id="product-search" name="search" placeholder="Search products..." autocomplete="off">
                            <button type="submit" id="search-icon-btn" aria-label="Search">
                                &#128269; </button>
                        </div>
                    </form>
                    <div class="suggestions-box" id="search-suggestions"></div> 
                </div>
            </li>
        <?php 
        } 
        ?>
        <li><a href="index1.php?category=pistol" class="nav-link <?php echo (isset($category) && $category === 'pistol') ? 'active' : ''; ?>">Pistol</a></li>
        <li><a href="index1.php?category=revolver" class="nav-link <?php echo (isset($category) && $category === 'revolver') ? 'active' : ''; ?>">Revolver</a></li>
        <li><a href="index1.php?category=SMG" class="nav-link <?php echo (isset($category) && $category === 'SMG') ? 'active' : ''; ?>">SMG</a></li>
        <li><a href="index1.php?category=shotgun" class="nav-link <?php echo (isset($category) && $category === 'shotgun') ? 'active' : ''; ?>">Shotgun</a></li>
        <li><a href="index1.php?category=rifle" class="nav-link <?php echo (isset($category) && $category === 'rifle') ? 'active' : ''; ?>">Rifle</a></li>
        <li><a href="index1.php?category=LMG" class="nav-link <?php echo (isset($category) && $category === 'LMG') ? 'active' : ''; ?>">LMG</a></li>
        <li><a href="index1.php?category=melee" class="nav-link <?php echo (isset($category) && $category === 'melee') ? 'active' : ''; ?>">Melee</a></li>
        <li><a href="index1.php?category=loadout" class="nav-link <?php echo (isset($category) && $category === 'loadout') ? 'active' : ''; ?>">Loadout</a></li>
     <li><a href="index1.php" class="nav-link <?php echo empty($category) ? 'active' : ''; ?>">All</a></li>
    </ul>

    
</nav>

<style> 
.search-item {
    order: -1;
    list-style: none;
    position: relative;
    margin-right: 10px;
}

.search-container {
    position: relative;
    width: auto; 
    z-index: 100;
}

.search-toggle-icon {
    padding: 8px 12px;
    border: none;
    background: transparent;
    cursor: pointer;
    font-size: 1.1rem;
    color: white;
    border-radius: 20px;
    transition: background-color 0.3s;
}

.search-toggle-icon:hover {
    background-color: rgba(255, 255, 255, 0.2);
}

.search-item form {
    display: none;
}

.search-item.active form {
    display: block;
    position: absolute;
    right: 0;
    top: 100%; 
    width: 280px; 
    max-width: 90vw;
    background-color: #2a4055; 
    padding: 5px;
    border-radius: 5px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);
    z-index: 200;
    opacity: 1;
    transform-origin: top right;
    transition: all 0.3s ease;
}

#product-search {
    width: 100%;
    padding: 8px 35px 8px 12px; 
    border: none;
    border-radius: 20px;
    font-size: 1rem;
    box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.1);
    background-color: white;
    color: #2a4055;
}


.suggestions-box {
    position: absolute;
    top: 100%;
    left: 5px; 
    width: calc(100% - 10px); 
    z-index: 200;
    background-color: white;
    border: 1px solid #ccc;
    border-top: none;
    border-radius: 0 0 8px 8px;
    max-height: 200px;
    overflow-y: auto;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);
    display: none;
}

.suggestion-item {
    padding: 8px 12px;
    cursor: pointer;
    color: #2a4055;
    text-align: right;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.suggestion-item:hover {
    background-color: #f0f0f0;
}

.search-input-group {
    position: relative;
    display: flex;
    width: 100%;
}

#search-icon-btn {
    position: absolute;
    right: 0;
    top: 0;
    height: 100%;
    padding: 0 10px;
    border: none;
    background: transparent;
    cursor: pointer;
    font-size: 1.1rem;
    color: #2a4055; 
    border-radius: 0 20px 20px 0;
}

#search-icon-btn:hover {
    color: #007bff;
}
</style>
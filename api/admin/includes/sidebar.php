<aside class="sidenav navbar navbar-vertical navbar-expand-xs border-0 border-radius-xl my-4 fixed-start ms-3   bg-gradient-blue" id="sidenav-main">
     <div class="sidenav-header">
      <p class="navbar-brand m-0" href="" target="_blank">
      <i class="fas fa-tint" id="loGo"></i>
        <span class="ms-1 m-0 font-weight-bold text-dark-blue" style="font-size: 25px; font-weight: bold; font-family:'Poppins'; font-weight: 500;">Eauclaire</span>
      </p>
    </div>
    <hr class="horizontal light mt-0 mb-2">
    <div class="collapse navbar-collapse  w-auto  max-height-vh-100" id="sidenav-collapse-main" style="overflow-x: hidden !important;">
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link text-dark-blue" href="index.php" id="side-bar-link-box">
            <div class="text-dark-blue text-center me-2 d-flex align-items-center justify-content-center">
              <i class="material-icons opacity-10" id="side-bar-icon">dashboard</i>
            </div>
            <span class="nav-link-text ms-1" id="side-bar-title">Dashboard</span>
          </a>
        </li>
                <!--------------- ORDERS --------------->
                <li class="nav-item">
          <a class="nav-link text-dark-blue " href="orders.php" id="side-bar-link-box">
            <div class="text-dark-blue text-center me-2 d-flex align-items-center justify-content-center">
              <i class="material-icons opacity-10" id="side-bar-icon">shopping_bag</i>
            </div>
            <span class="nav-link-text ms-1" id="side-bar-title">Orders</span>
          </a>
        </li>
                <li class="nav-item">
                  <a class="nav-link text-dark-blue " href="sales_report.php" id="side-bar-link-box">
                    <div class="text-dark-blue text-center me-2 d-flex align-items-center justify-content-center">
                      <i class="material-icons opacity-10" id="side-bar-icon">insights</i>
                    </div>
                    <span class="nav-link-text ms-1" id="side-bar-title">Sales Report</span>
                  </a>
                </li>
        <!--------------- CATEGORIES GROUP --------------->
        <li class="nav-item">
          <a class="nav-link text-dark-blue d-flex align-items-center justify-content-between" id="side-bar-link-box" data-bs-toggle="collapse" href="#categoriesSubmenu" role="button" aria-expanded="false" aria-controls="categoriesSubmenu">
            <div class="d-flex align-items-center">
              <div class="text-dark-blue text-center me-2 d-flex align-items-center justify-content-center">
                <i class="material-icons opacity-10" id="side-bar-icon">category</i>
              </div>
              <span class="nav-link-text ms-1" id="side-bar-title">Categories</span>
            </div>
            <i class="material-icons opacity-10">expand_more</i>
          </a>
          <div class="collapse sub-nav-collapse" id="categoriesSubmenu">
            <ul class="nav flex-column sub-nav ms-5 mt-1">
              <li class="nav-item">
                <a class="nav-link text-dark-blue py-1" href="category.php">
                  <span id="side-bar-sub-title">View Categories</span>
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link text-dark-blue py-1" href="addCategory.php">
                  <span id="side-bar-sub-title">Add Category</span>
                </a>
              </li>
            </ul>
          </div>
        </li>
        <!--------------- PRODUCTS GROUP --------------->
        <li class="nav-item">
          <a class="nav-link text-dark-blue d-flex align-items-center justify-content-between" id="side-bar-link-box" data-bs-toggle="collapse" href="#productsSubmenu" role="button" aria-expanded="false" aria-controls="productsSubmenu">
            <div class="d-flex align-items-center">
              <div class="text-dark-blue text-center me-2 d-flex align-items-center justify-content-center">
                <i class="material-icons opacity-10" id="side-bar-icon">local_drink</i>
              </div>
              <span class="nav-link-text ms-1" id="side-bar-title">Products</span>
            </div>
            <i class="material-icons opacity-10">expand_more</i>
          </a>
          <div class="collapse sub-nav-collapse" id="productsSubmenu">
            <ul class="nav flex-column sub-nav ms-5 mt-1">
              <li class="nav-item">
                <a class="nav-link text-dark-blue py-1" href="product.php">
                  <span id="side-bar-sub-title">View Products</span>
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link text-dark-blue py-1" href="addProduct.php">
                  <span id="side-bar-sub-title">Add Product</span>
                </a>
              </li>
            </ul>
          </div>
        </li>
        <!--------------- Inventory --------------->
        <li class="nav-item">
          <a class="nav-link text-dark-blue " href="inventory.php" id="side-bar-link-box">
            <div class="text-dark-blue text-center me-2 d-flex align-items-center justify-content-center">
              <i class="material-icons opacity-10" id="side-bar-icon">add</i>
            </div>
            <span class="nav-link-text ms-1" id="side-bar-title">Inventory</span>
          </a>
        </li>
        <!--------------- CUSTOMER --------------->
        <li class="nav-item">
          <a class="nav-link text-dark-blue " href="users.php" id="side-bar-link-box">
            <div class="text-dark-blue text-center me-2 d-flex align-items-center justify-content-center">
              <i class="material-icons opacity-10" id="side-bar-icon">people_alt</i>
            </div>
            <span class="nav-link-text ms-1" id="side-bar-title">Users</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-dark-blue " href="userMessage.php" id="side-bar-link-box">
            <div class="text-dark-blue text-center me-2 d-flex align-items-center justify-content-center">
              <i class="material-icons opacity-10" id="side-bar-icon">mail</i>
            </div>
            <span class="nav-link-text ms-1" id="side-bar-title">Messages</span>
          </a>
        </li>
    </div>
    <!--------------- LOGOUT BUTTON --------------->
    <div class="sidenav-footer position-absolute w-100 bottom-0 ">
      <div class="mx-3">
        <a class="btn bg-primary mt-4 w-100 text-white" href="../logout.php">Logout</a>
      </div>
    </div>
    <!------------------- Custom Scroll Bar ------------------->
    <div class="scrollbar scrollbar-lady-lips">
      <div class="force-overflow"></div>
    </div>
  </aside>
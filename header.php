<!doctype html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>EventEase<?= isset($pageTitle) ? " - $pageTitle" : '' ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link
    href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Great+Vibes&display=swap"
    rel="stylesheet" />
  <style>
    :root {
      --black: #181414;
      --dark: #221c1c;
      --red: #b5303a;
      --red-dark: #8f2530;
      --gold: #a68b52;
      --cream: #faf7f2;
      --gray: #6b6461;
      --line: #e7e1da;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: "Poppins", sans-serif;
      color: #2b2626;
      background: var(--cream);
      -webkit-font-smoothing: antialiased;
    }

    a {
      text-decoration: none;
      color: inherit;
    }

    ul {
      list-style: none;
    }

    img {
      max-width: 100%;
      display: block;
    }

    /* ===== HEADER ===== */
    header {
      position: sticky;
      top: 0;
      z-index: 100;
      background: var(--black);
      color: #fff;
    }

    .nav-wrap {
      max-width: 1200px;
      margin: 0 auto;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 16px 24px;
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 10px;
      font-weight: 600;
      letter-spacing: 0.5px;
    }

    .brand .bars {
      display: flex;
      flex-direction: column;
      gap: 4px;
      cursor: pointer;
    }

    .brand .bars span {
      width: 20px;
      height: 2px;
      background: #fff;
      display: block;
    }

    nav.links {
      display: flex;
      gap: 36px;
      font-size: 14px;
      letter-spacing: 0.3px;
    }

    nav.links a {
      padding: 6px 2px;
      color: #cfc9c6;
      transition: color 0.2s;
      position: relative;
    }

    nav.links a.active {
      color: #fff;
    }

    nav.links a.active::after {
      content: "";
      position: absolute;
      left: 0;
      right: 0;
      bottom: -18px;
      height: 2px;
      background: var(--red);
    }

    nav.links a:hover {
      color: #fff;
    }

    .nav-right {
      display: flex;
      align-items: center;
      gap: 22px;
    }

    .login {
      display: flex;
      align-items: center;
      gap: 6px;
      font-size: 13px;
      color: #cfc9c6;
    }

    .book-btn {
      background: var(--red);
      color: #fff;
      font-size: 13px;
      font-weight: 600;
      padding: 12px 22px;
      letter-spacing: 0.5px;
      border: none;
      cursor: pointer;
      transition: background 0.2s;
    }

    .book-btn:hover {
      background: var(--red-dark);
    }

    /* ===== HERO ===== */
    .hero {
      position: relative;
      min-height: 520px;
      background:
        linear-gradient(180deg,
          rgba(15, 12, 12, 0.55),
          rgba(15, 12, 12, 0.75)),
        url("https://images.unsplash.com/photo-1519167758481-83f550bb49b3?q=80&w=1600&auto=format&fit=crop") center/cover no-repeat;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      text-align: center;
      color: #fff;
      padding: 80px 24px 60px;
    }

    .hero h1 {
      font-family: "Great Vibes", cursive;
      font-size: 64px;
      font-weight: 400;
      margin-bottom: 16px;
    }

    .hero p {
      max-width: 520px;
      font-size: 14px;
      line-height: 1.7;
      color: #e8e3df;
      font-weight: 300;
    }

    .icon-strip {
      max-width: 900px;
      margin: -46px auto 0;
      background: #fff;
      display: flex;
      justify-content: space-around;
      align-items: center;
      padding: 26px 20px;
      box-shadow: 0 12px 30px rgba(0, 0, 0, 0.12);
      position: relative;
      z-index: 5;
      border-radius: 2px;
    }

    .icon-strip .item {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 10px;
    }

    .icon-strip .circle {
      width: 50px;
      height: 50px;
      border-radius: 50%;
      background: var(--cream);
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--red-dark);
      font-size: 20px;
    }

    section {
      padding: 70px 24px;
    }

    .section-inner {
      max-width: 1100px;
      margin: 0 auto;
    }

    .center-copy {
      text-align: center;
      max-width: 640px;
      margin: 0 auto 10px;
    }

    .center-copy h2 {
      font-size: 30px;
      font-weight: 600;
      margin-bottom: 14px;
    }

    .center-copy p {
      color: var(--gray);
      font-size: 14px;
      line-height: 1.8;
      font-weight: 300;
    }

    /* WHY CHOOSE US - dark */
    .why {
      background: var(--black);
      color: #fff;
      padding: 70px 24px;
    }

    .why h2 {
      text-align: center;
      font-size: 26px;
      font-weight: 600;
      letter-spacing: 1px;
      margin-bottom: 36px;
    }

    .tabs {
      display: flex;
      justify-content: center;
      gap: 34px;
      margin-bottom: 34px;
      font-size: 13px;
      color: #9c9491;
    }

    .tabs span {
      cursor: pointer;
      padding-bottom: 6px;
      transition: color 0.2s;
    }

    .tabs span.active {
      color: #fff;
      border-bottom: 2px solid var(--red);
    }

    .tab-content {
      display: none;
      max-width: 1000px;
      margin: 24px auto 0;
      text-align: center;
      font-size: 14px;
      line-height: 1.8;
      color: #d4ceca;
      font-weight: 300;
    }

    .tab-content.active {
      display: block;
    }

    .gallery {
      max-width: 1000px;
      margin: 24px auto 0;
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 16px;
    }

    .gallery img {
      width: 100%;
      height: 190px;
      object-fit: cover;
      border-radius: 2px;
    }

    .view-all {
      display: block;
      margin: 34px auto 0;
      background: var(--red);
      color: #fff;
      border: none;
      padding: 13px 40px;
      font-size: 13px;
      letter-spacing: 0.5px;
      cursor: pointer;
      transition: background 0.2s;
    }

    .view-all:hover {
      background: var(--red-dark);
    }

    /* stats/portfolio strip on home */
    .stats {
      max-width: 1100px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
    }

    .stat-card {
      position: relative;
      border-radius: 2px;
      overflow: hidden;
      height: 220px;
    }

    .stat-card img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .stat-card .overlay {
      position: absolute;
      inset: 0;
      background: linear-gradient(transparent 40%, rgba(0, 0, 0, 0.8));
    }

    .stat-card .info {
      position: absolute;
      left: 0;
      right: 0;
      bottom: 0;
      padding: 18px 20px;
      color: #fff;
    }

    .stat-card .info .num {
      font-size: 28px;
      font-weight: 700;
      letter-spacing: 0.5px;
    }

    .stat-card .info .label {
      font-size: 12px;
      color: #cfc9c6;
      letter-spacing: 0.5px;
      text-transform: uppercase;
      margin-top: 2px;
    }

    footer {
      background: var(--black);
      color: #8f8885;
      text-align: center;
      padding: 20px;
      font-size: 12px;
    }

    /* ===== EVENTS PAGE ===== */
    .page-title-strip {
      background:
        linear-gradient(180deg, rgba(15, 12, 12, 0.6), rgba(15, 12, 12, 0.8)),
        url("https://images.unsplash.com/photo-1465146344425-f00d5f5c8f07?q=80&w=1600&auto=format&fit=crop") center/cover no-repeat;
      color: #fff;
      text-align: center;
      padding: 60px 24px;
      font-size: 26px;
      font-weight: 600;
      letter-spacing: 1px;
    }

    .event-cards {
      max-width: 900px;
      margin: 50px auto;
      display: flex;
      flex-direction: column;
      gap: 22px;
      padding: 0 24px;
    }

    .event-card {
      display: grid;
      grid-template-columns: 220px 1fr;
      background: #2a2323;
      color: #fff;
      border-radius: 2px;
      overflow: hidden;
    }

    .event-card img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .event-card .content {
      padding: 24px 26px;
    }

    .event-card h3 {
      font-size: 19px;
      margin-bottom: 6px;
    }

    .event-card .desc {
      color: #b7afac;
      font-size: 12px;
      margin-bottom: 12px;
    }

    .event-card ul {
      color: #d6cfcc;
      font-size: 13px;
      line-height: 1.9;
    }

    .event-card ul li::before {
      content: "• ";
      color: var(--red);
    }

    .booking-table {
      max-width: 900px;
      margin: 0 auto 60px;
      padding: 0 24px;
    }

    .booking-table h2 {
      text-align: center;
      font-size: 22px;
      margin-bottom: 24px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      font-size: 13px;
    }

    th {
      text-align: left;
      color: var(--gray);
      font-weight: 500;
      padding: 10px 6px;
      border-bottom: 1px solid var(--line);
      font-size: 11px;
      letter-spacing: 0.5px;
      text-transform: uppercase;
    }

    td {
      padding: 14px 6px;
      border-bottom: 1px solid var(--line);
      color: #2b2626;
    }

    .empty-row td {
      text-align: center;
      color: #b8b2ae;
      padding: 30px 0;
    }

    /* ===== SERVICE PAGE ===== */
    .service-meta {
      max-width: 900px;
      margin: -40px auto 0;
      position: relative;
      z-index: 5;
      background: #fff;
      display: flex;
      box-shadow: 0 12px 30px rgba(0, 0, 0, 0.1);
    }

    .service-meta .m {
      flex: 1;
      text-align: center;
      padding: 24px 10px;
    }

    .service-meta .m b {
      display: block;
      font-size: 22px;
      color: var(--red-dark);
    }

    .service-meta .m span {
      font-size: 11px;
      color: var(--gray);
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .service-meta .check {
      flex: 1.2;
      background: var(--gold);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 12px;
      font-weight: 600;
      letter-spacing: 0.5px;
      cursor: pointer;
    }

    .service-list {
      max-width: 900px;
      margin: 60px auto;
      padding: 0 24px;
      display: flex;
      flex-direction: column;
      gap: 40px;
    }

    .service-item {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 30px;
      align-items: center;
    }

    .service-item.reverse .img-box {
      order: 2;
    }

    .service-item .img-box img {
      width: 100%;
      height: 220px;
      object-fit: cover;
      border-radius: 2px;
    }

    .stars {
      color: #e0a530;
      font-size: 13px;
      margin-bottom: 8px;
      letter-spacing: 2px;
    }

    .service-item h3 {
      font-size: 19px;
      margin-bottom: 8px;
    }

    .service-item p {
      color: var(--gray);
      font-size: 13px;
      line-height: 1.8;
      font-weight: 300;
    }

    /* ===== CONTACT PAGE ===== */
    .contact-wrap {
      max-width: 800px;
      margin: 50px auto 70px;
      padding: 0 24px;
    }

    .contact-form {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
      background: #f1ede8;
      padding: 30px;
      border-radius: 2px;
    }

    .contact-form input,
    .contact-form textarea {
      border: 1px solid var(--line);
      background: #fff;
      padding: 14px 16px;
      font-family: inherit;
      font-size: 13px;
      outline: none;
    }

    .contact-form textarea {
      grid-column: 1 / -1;
      min-height: 150px;
      resize: vertical;
    }

    .contact-form .send {
      grid-column: 1 / -1;
      justify-self: start;
      background: var(--red);
      color: #fff;
      border: none;
      padding: 13px 34px;
      font-size: 13px;
      letter-spacing: 0.5px;
      cursor: pointer;
    }

    .review-block {
      margin-top: 36px;
      display: flex;
      align-items: center;
      gap: 14px;
    }

    .review-block .stars {
      font-size: 18px;
      margin: 0;
    }

    /* ===== BOOKING PAGE ===== */
    .booking-wrap {
      max-width: 1100px;
      margin: 50px auto 70px;
      padding: 0 24px;
    }

    .booking-intro {
      text-align: center;
      margin-bottom: 36px;
    }

    .booking-intro h2 {
      font-size: 28px;
      font-weight: 600;
      margin-bottom: 10px;
    }

    .booking-intro p {
      color: var(--gray);
      font-size: 14px;
      font-weight: 300;
    }

    .booking-layout {
      display: flex;
      gap: 30px;
      align-items: flex-start;
    }

    /* Steps Sidebar */
    .booking-steps {
      width: 200px;
      flex-shrink: 0;
      padding-top: 8px;
    }

    .booking-steps .step {
      display: flex;
      gap: 14px;
      position: relative;
      cursor: pointer;
    }

    .booking-steps .step+.step {
      margin-top: 0;
    }

    .step-marker {
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    .step-dot {
      width: 34px;
      height: 34px;
      border-radius: 50%;
      background: #ddd;
      color: #888;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 13px;
      font-weight: 600;
      flex-shrink: 0;
      transition: background 0.2s, color 0.2s;
    }

    .step.active .step-dot {
      background: var(--red);
      color: #fff;
    }

    .step-line {
      width: 2px;
      flex: 1;
      min-height: 28px;
      background: #ddd;
      margin: 4px 0;
    }

    .step.active .step-line {
      background: var(--red);
    }

    .step-text {
      display: flex;
      flex-direction: column;
      gap: 2px;
      padding-top: 6px;
    }

    .step-text .step-label {
      font-size: 10px;
      color: #aaa;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .step.active .step-label {
      color: var(--red);
      font-weight: 600;
    }

    .step-text .step-name {
      font-size: 13px;
      font-weight: 500;
      color: #999;
    }

    .step.active .step-name {
      color: var(--dark);
      font-weight: 600;
    }

    /* Step Panels */
    .step-panel {
      display: none;
      flex: 1;
    }

    .step-panel.active {
      display: block;
    }

    .step-actions {
      display: flex;
      gap: 12px;
      justify-content: flex-end;
      margin-top: 24px;
      padding-top: 20px;
      border-top: 1px solid var(--line);
    }

    .btn-next {
      background: var(--red);
      color: #fff;
      border: none;
      padding: 12px 28px;
      font-size: 13px;
      font-weight: 600;
      letter-spacing: 0.5px;
      cursor: pointer;
      border-radius: 2px;
      transition: background 0.2s;
    }

    .btn-next:hover {
      background: var(--red-dark);
    }

    .btn-back {
      background: #fff;
      color: var(--gray);
      border: 1px solid var(--line);
      padding: 12px 28px;
      font-size: 13px;
      font-weight: 500;
      cursor: pointer;
      border-radius: 2px;
      transition: background 0.2s;
    }

    .btn-back:hover {
      background: #f5f5f5;
    }

    /* Booking Form */
    .booking-form {
      background: #f1ede8;
      padding: 36px 30px;
      border-radius: 2px;
    }

    .booking-section {
      margin-bottom: 32px;
    }

    .booking-section h3 {
      font-size: 16px;
      font-weight: 600;
      margin-bottom: 18px;
      padding-bottom: 8px;
      border-bottom: 1px solid var(--line);
      color: var(--dark);
    }

    .booking-form .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
      margin-bottom: 16px;
    }

    .booking-form .form-group {
      margin-bottom: 16px;
    }

    .booking-form .form-group label {
      display: block;
      font-size: 12px;
      font-weight: 500;
      color: var(--gray);
      margin-bottom: 6px;
    }

    .booking-form .form-group input,
    .booking-form .form-group select,
    .booking-form .form-group textarea {
      width: 100%;
      padding: 12px 14px;
      border: 1px solid var(--line);
      border-radius: 2px;
      font-family: inherit;
      font-size: 13px;
      background: #fff;
      outline: none;
      transition: border-color 0.2s;
    }

    .booking-form .form-group input:focus,
    .booking-form .form-group select:focus,
    .booking-form .form-group textarea:focus {
      border-color: var(--red);
    }

    .booking-form .form-group textarea {
      resize: vertical;
    }

    .booking-submit {
      background: var(--red);
      color: #fff;
      border: none;
      padding: 14px 0;
      font-size: 14px;
      font-weight: 600;
      letter-spacing: 0.5px;
      cursor: pointer;
      border-radius: 2px;
      transition: background 0.2s;
    }

    .booking-submit:hover {
      background: var(--red-dark);
    }

    /* Service check grid */
    .service-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
    }

    .service-check {
      display: flex;
      align-items: center;
      gap: 10px;
      background: #fff;
      padding: 12px 14px;
      border: 1px solid var(--line);
      border-radius: 2px;
      cursor: pointer;
      font-size: 13px;
      transition: border-color 0.2s;
    }

    .service-check:hover {
      border-color: var(--red);
    }

    /* Confirmation grid */
    .confirm-grid {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .confirm-grid>div {
      display: flex;
      padding: 10px 0;
      border-bottom: 1px solid var(--line);
    }

    .confirm-label {
      width: 120px;
      font-weight: 500;
      color: var(--gray);
      font-size: 13px;
    }

    .confirm-value {
      font-size: 13px;
      color: var(--dark);
    }

    /* ===== Menu Grid ===== */
    .menu-category {
      margin-bottom: 20px;
    }
    .menu-cat-title {
      font-size: 14px;
      font-weight: 600;
      color: var(--dark);
      margin: 0 0 10px;
      padding-bottom: 6px;
      border-bottom: 1px solid var(--line);
    }
    .menu-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
    }
    .menu-item {
      display: flex;
      flex-direction: column;
      background: #fff;
      border: 1px solid var(--line);
      border-radius: 6px;
      cursor: pointer;
      font-size: 13px;
      transition: border-color 0.2s, box-shadow 0.2s;
      overflow: hidden;
      position: relative;
    }
    .menu-item:hover {
      border-color: var(--red);
      box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    }
    .menu-item input[type="checkbox"] {
      position: absolute;
      top: 8px;
      right: 8px;
      z-index: 2;
      accent-color: var(--red);
      width: 16px;
      height: 16px;
      cursor: pointer;
    }
    .menu-img {
      width: 100%;
      height: 110px;
      object-fit: cover;
      display: block;
    }
    .menu-info {
      display: flex;
      align-items: center;
      padding: 8px 10px;
      gap: 6px;
    }
    .menu-name {
      flex: 1;
      font-size: 12px;
      font-weight: 500;
      line-height: 1.3;
    }
    .menu-price {
      font-weight: 600;
      color: var(--red);
      font-size: 12px;
      white-space: nowrap;
    }
    /* Meal time tabs */
    .meal-tabs {
      display: flex;
      gap: 8px;
      margin-bottom: 20px;
      flex-wrap: wrap;
    }
    .meal-tab {
      flex: 1;
      min-width: 80px;
      padding: 10px 16px;
      border: 1px solid var(--line);
      border-radius: 2px;
      background: #fff;
      font-family: inherit;
      font-size: 13px;
      font-weight: 500;
      color: var(--gray);
      cursor: pointer;
      transition: all 0.2s;
      text-align: center;
    }
    .meal-tab:hover {
      border-color: var(--red);
      color: var(--dark);
    }
    .meal-tab.active {
      background: var(--red);
      border-color: var(--red);
      color: #fff;
    }
    .menu-total-row {
      display: flex;
      justify-content: flex-end;
      gap: 12px;
      padding: 14px 0;
      font-size: 16px;
      font-weight: 700;
      border-top: 2px solid var(--dark);
      margin-top: 8px;
    }
    /* ===== VENUE 3D VIEWER ===== */
    .venue-viewer-layout {
      display: flex;
      gap: 20px;
      min-height: 500px;
      width: 70rem;
    }

    .viewer-3d-wrap {
      flex: 1;
      display: flex;
      flex-direction: column;
      background: #1a1a1a;
      border-radius: 2px;
      overflow: hidden;
      position: relative;
      min-height: 500px;
    }

    .viewer-toolbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 10px 16px;
      background: #222;
      color: #ccc;
      font-size: 12px;
    }

    .viewer-title {
      font-weight: 600;
      color: #fff;
    }

    .viewer-hint {
      color: #777;
      font-size: 11px;
    }

    #threeContainer {
      flex: 1;
      width: 100%;
      min-height: 440px;
      position: relative;
    }

    .viewer-loading {
      position: absolute;
      inset: 0;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 14px;
      color: #888;
      font-size: 13px;
      background: #1a1a1a;
      z-index: 2;
    }

    .spinner {
      width: 36px;
      height: 36px;
      border: 3px solid #333;
      border-top-color: var(--red);
      border-radius: 50%;
      animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
      to {
        transform: rotate(360deg);
      }
    }

    /* Right Panel (decoration + venues) */
    .right-panel {
      width: 520px;
      flex-shrink: 0;
      background: #f1ede8;
      border-radius: 2px;
      display: flex;
      flex-direction: column;
      overflow: hidden;
    }

    .right-columns {
      display: flex;
      width: 100%;
      gap: 16px;
      flex: 1;
      min-height: 0;
      padding: 16px;
    }

    .deco-section {
      flex: 1;
      padding: 16px;
      background: #fff;
      border-radius: 4px;
    }

    .deco-section h3,
    .venue-list-section h3 {
      font-size: 14px;
      font-weight: 600;
      color: var(--dark);
      margin-bottom: 4px;
    }

    .deco-desc {
      font-size: 11px;
      color: var(--gray);
      line-height: 1.5;
      margin-bottom: 10px;
    }

    .deco-options {
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .deco-btn {
      display: flex;
      align-items: center;
      gap: 8px;
      background: #fff;
      border: 2px solid var(--line);
      border-radius: 3px;
      padding: 8px 10px;
      font-size: 11px;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.2s;
      text-align: left;
      color: var(--dark);
    }

    .deco-btn:hover {
      border-color: #bbb;
    }

    .deco-btn.active {
      border-color: var(--red);
      background: #fff5f5;
    }

    .deco-swatch {
      width: 16px;
      height: 16px;
      border-radius: 50%;
      flex-shrink: 0;
      border: 1px solid rgba(0, 0, 0, 0.1);
    }

    /* Venue List */
    .venue-list-section {
      flex: 1;
      padding: 16px;
      background: #fff;
      border-radius: 4px;
      overflow-y: auto;
    }

    .venue-cards {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .venue-card {
      display: grid;
      grid-template-columns: auto 1fr auto;
      gap: 8px;
      align-items: center;
      background: #fff;
      border: 2px solid var(--line);
      border-radius: 3px;
      padding: 10px 12px;
      cursor: pointer;
      transition: all 0.2s;
    }

    .venue-card:hover {
      border-color: #bbb;
    }

    .venue-card.active {
      border-color: var(--red);
      background: #fff5f5;
    }

    .venue-card.disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }

    .venue-card input {
      accent-color: var(--red);
    }

    .venue-name {
      font-size: 12px;
      font-weight: 600;
      color: var(--dark);
    }

    .venue-capacity {
      font-size: 10px;
      color: var(--gray);
      grid-column: 2;
    }

    .venue-status {
      font-size: 10px;
      font-weight: 700;
      padding: 3px 10px;
      border-radius: 12px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      transition: all .15s;
    }

    .venue-status.available {
      background: #e6f7e6;
      color: #2e7d32;
      box-shadow: inset 0 0 0 1px rgba(46,125,50,.15);
    }

    .venue-status.booked {
      background: #fce4e4;
      color: #b5303a;
      box-shadow: inset 0 0 0 1px rgba(181,48,58,.15);
    }

      /* ===== AUTH PAGES ===== */
      .auth-wrap {
        min-height: 60vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 60px 24px;
      }
      .auth-box {
        width: 100%;
        max-width: 420px;
        background: #fff;
        padding: 36px 32px;
        border-radius: 4px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
      }
      .auth-box h2 {
        font-size: 24px;
        margin-bottom: 4px;
      }
      .auth-desc {
        font-size: 13px;
        color: var(--gray);
        margin-bottom: 24px;
      }
      .auth-error {
        background: #fce4e4;
        color: #b5303a;
        font-size: 13px;
        padding: 10px 14px;
        border-radius: 2px;
        margin-bottom: 16px;
      }
      .auth-form .form-group {
        margin-bottom: 16px;
      }
      .auth-form label {
        display: block;
        font-size: 12px;
        font-weight: 500;
        color: var(--gray);
        margin-bottom: 6px;
      }
      .auth-form input {
        width: 100%;
        padding: 12px 14px;
        border: 1px solid var(--line);
        border-radius: 2px;
        font-family: inherit;
        font-size: 13px;
        outline: none;
        transition: border-color 0.2s;
      }
      .auth-form input:focus {
        border-color: var(--red);
      }
      .auth-btn {
        width: 100%;
        background: var(--red);
        color: #fff;
        border: none;
        padding: 13px 0;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        border-radius: 2px;
        margin-top: 8px;
        transition: background 0.2s;
      }
      .auth-btn:hover {
        background: var(--red-dark);
      }
      .auth-switch {
        text-align: center;
        font-size: 13px;
        color: var(--gray);
        margin-top: 20px;
      }
      .auth-switch a {
        color: var(--red);
        font-weight: 500;
      }

      /* ===== STEP 5 PAYMENT ===== */
.pay-summary-rows {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-bottom: 8px;
}
.pay-summary-row {
  display: flex;
  justify-content: space-between;
  font-size: 13px;
  color: #555;
}
.pay-summary-row.pay-total {
  font-size: 16px;
  font-weight: 700;
  color: var(--dark);
  border-top: 2px solid var(--dark);
  margin-top: 8px;
  padding-top: 10px;
}
.pay-method-tabs {
  display: flex;
  gap: 8px;
  margin-bottom: 20px;
}
.pay-method {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  padding: 14px 8px;
  background: #fff;
  border: 2px solid var(--line);
  border-radius: 4px;
  cursor: pointer;
  font-size: 11px;
  font-weight: 500;
  transition: all 0.2s;
  text-align: center;
  color: var(--dark);
}
.pay-method:hover {
  border-color: #bbb;
}
.pay-method.active {
  border-color: var(--red);
  background: #fff5f5;
}
.pay-icon {
  font-size: 22px;
}
.pay-fields {
  display: none;
}
.pay-fields.active {
  display: block;
}
.pay-fields .form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
  margin-bottom: 0;
}
.pay-field-note {
  font-size: 12px;
  color: var(--gray);
  font-style: italic;
  margin-top: 4px;
}
.pay-submit-btn {
  width: 100%;
  background: var(--red);
  color: #fff;
  border: none;
  padding: 14px 0;
  font-size: 15px;
  font-weight: 700;
  cursor: pointer;
  border-radius: 2px;
  margin-top: 18px;
  transition: background 0.2s;
}
.pay-submit-btn:hover {
  background: var(--red-dark);
}

/* ===== PAYMENT PAGE ===== */
      .payment-wrap {
        max-width: 800px;
        margin: 50px auto 70px;
        padding: 0 24px;
      }
      .payment-layout {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 24px;
        align-items: start;
      }
      .payment-summary {
        background: #fff;
        padding: 28px 24px;
        border-radius: 4px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
      }
      .payment-summary h3,
      .payment-form-box h3 {
        font-size: 16px;
        font-weight: 600;
        margin-bottom: 16px;
        padding-bottom: 10px;
        border-bottom: 1px solid var(--line);
      }
      .summary-rows {
        display: flex;
        flex-direction: column;
        gap: 10px;
      }
      .summary-row {
        display: flex;
        justify-content: space-between;
        font-size: 13px;
        color: #555;
      }
      .summary-row.total {
        font-size: 16px;
        font-weight: 700;
        color: var(--dark);
        border-top: 2px solid var(--dark);
        margin-top: 8px;
        padding-top: 12px;
      }
      .payment-form-box {
        background: #fff;
        padding: 28px 24px;
        border-radius: 4px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
      }
      .pay-tabs {
        display: flex;
        gap: 0;
        margin-bottom: 20px;
        border: 1px solid var(--line);
        border-radius: 4px;
        overflow: hidden;
      }
      .pay-tab {
        flex: 1;
        padding: 10px;
        text-align: center;
        font-size: 12px;
        font-weight: 500;
        background: #f9f9f9;
        border: none;
        cursor: pointer;
        transition: all 0.2s;
      }
      .pay-tab.active {
        background: var(--red);
        color: #fff;
      }
      .pay-panel {
        display: none;
      }
      .pay-panel.active {
        display: block;
      }
      .pay-panel .form-group {
        margin-bottom: 14px;
      }
      .pay-panel label {
        display: block;
        font-size: 12px;
        font-weight: 500;
        color: var(--gray);
        margin-bottom: 6px;
      }
      .pay-panel input,
      .pay-panel select {
        width: 100%;
        padding: 11px 14px;
        border: 1px solid var(--line);
        border-radius: 2px;
        font-family: inherit;
        font-size: 13px;
        outline: none;
      }
      .pay-panel input:focus,
      .pay-panel select:focus {
        border-color: var(--red);
      }
      .pay-note {
        font-size: 12px;
        color: var(--gray);
        font-style: italic;
        margin-top: 4px;
      }
      .pay-btn {
        width: 100%;
        background: var(--red);
        color: #fff;
        border: none;
        padding: 14px 0;
        font-size: 15px;
        font-weight: 700;
        cursor: pointer;
        border-radius: 2px;
        margin-top: 18px;
        transition: background 0.2s;
      }
      .pay-btn:hover {
        background: var(--red-dark);
      }

      /* ===== INVOICE PAGE ===== */
      .invoice-wrap {
        max-width: 700px;
        margin: 50px auto 70px;
        padding: 0 24px;
      }
      .invoice-box {
        background: #fff;
        border: 1px solid #e0e0e0;
        padding: 36px 32px;
        border-radius: 4px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
      }
      .invoice-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
      }
      .invoice-header h2 {
        font-size: 26px;
        margin: 0;
      }
      .invoice-subtitle {
        font-size: 13px;
        color: #888;
        margin: 2px 0 0;
      }
      .invoice-badge {
        background: #2e7d32;
        color: #fff;
        padding: 6px 22px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.5px;
      }
      .invoice-meta {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-bottom: 28px;
        padding: 18px 16px;
        background: #f9f9f9;
        border-radius: 4px;
      }
      .meta-label {
        display: block;
        font-size: 10px;
        color: #999;
        text-transform: uppercase;
        letter-spacing: 0.5px;
      }
      .meta-value {
        font-size: 13px;
        font-weight: 500;
        color: var(--dark);
      }
      .invoice-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 20px;
      }
      .invoice-table th {
        text-align: left;
        padding: 10px 8px;
        border-bottom: 2px solid #ddd;
        font-size: 11px;
        text-transform: uppercase;
        color: #999;
        letter-spacing: 0.5px;
      }
      .invoice-table td {
        padding: 12px 8px;
        border-bottom: 1px solid #eee;
        font-size: 13px;
      }
      .invoice-table .amt {
        text-align: right;
        font-weight: 600;
      }
      .invoice-table .total-row td {
        font-size: 15px;
        font-weight: 700;
        border-top: 2px solid var(--dark);
        border-bottom: none;
        padding-top: 14px;
      }
      .invoice-footer {
        display: flex;
        justify-content: space-between;
        font-size: 12px;
        color: #999;
        padding-top: 16px;
        border-top: 1px solid #eee;
        margin-bottom: 24px;
      }
      .invoice-download {
        width: 100%;
        background: var(--red);
        color: #fff;
        border: none;
        padding: 13px 0;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        border-radius: 2px;
        transition: background 0.2s;
      }
      .invoice-download:hover {
        background: var(--red-dark);
      }

      @media (max-width: 820px) {
      nav.links {
        display: none;
      }

      .hero h1 {
        font-size: 44px;
      }

      .icon-strip {
        flex-wrap: wrap;
        gap: 20px;
      }

      .gallery {
        grid-template-columns: repeat(2, 1fr);
      }

      .stats {
        grid-template-columns: 1fr;
      }

      .event-card {
        grid-template-columns: 1fr;
      }

      .event-card img {
        height: 160px;
      }

      .service-item,
      .service-item.reverse {
        grid-template-columns: 1fr;
      }

      .service-item.reverse .img-box {
        order: 0;
      }

      .booking-layout {
        flex-direction: column;
      }

      .booking-steps {
        width: 100%;
        display: flex;
        justify-content: space-between;
        padding-top: 0;
        overflow-x: auto;
      }

      .booking-steps .step {
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 6px;
        flex: 1;
        min-width: 60px;
      }

      .booking-steps .step-line {
        display: none;
      }

      .booking-steps .step-text {
        padding-top: 0;
        align-items: center;
      }

      .venue-viewer-layout {
        flex-direction: column;
      }

      .right-panel {
        width: 100%;
      }

      .right-columns {
        flex-direction: column;
      }

      .venue-card {
        grid-template-columns: auto 1fr;
      }

      .venue-status {
        grid-column: 2;
        justify-self: start;
        font-size: 9px;
        padding: 2px 8px;
      }

      .service-grid {
        grid-template-columns: 1fr;
      }

        .booking-form .form-row {
          grid-template-columns: 1fr;
        }
        .pay-method-tabs {
          flex-direction: column;
        }
        .pay-fields .form-row {
          grid-template-columns: 1fr;
        }
        .payment-layout {
          grid-template-columns: 1fr;
        }
        .invoice-meta {
          grid-template-columns: 1fr;
        }
        .contact-form {
        grid-template-columns: 1fr;
      }

      .service-meta {
        flex-direction: column;
      }
    }

    /* ========== Custom Dialog ========== */
    .dialog-overlay {
      position: fixed;
      inset: 0;
      background: rgba(0,0,0,0.55);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 9999;
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.25s ease;
    }
    .dialog-overlay.active {
      opacity: 1;
      pointer-events: auto;
    }
    .dialog-box {
      background: #1a1a2e;
      border: 1px solid #333;
      border-radius: 16px;
      padding: 32px 40px;
      max-width: 400px;
      width: 90%;
      text-align: center;
      box-shadow: 0 20px 60px rgba(0,0,0,0.6);
      transform: scale(0.9);
      transition: transform 0.25s ease;
    }
    .dialog-overlay.active .dialog-box {
      transform: scale(1);
    }
    .dialog-icon {
      width: 48px;
      height: 48px;
      border-radius: 50%;
      background: #b5303a;
      color: #fff;
      font-size: 24px;
      font-weight: 700;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 16px;
    }
    .dialog-text {
      color: #ddd;
      font-size: 15px;
      line-height: 1.5;
      margin: 0 0 24px;
    }
    .dialog-btn {
      background: #b5303a;
      color: #fff;
      border: none;
      border-radius: 8px;
      padding: 10px 36px;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      transition: background 0.2s;
    }
    .dialog-btn:hover {
      background: #d43b47;
    }
  </style>
</head>

<body>
  <header>
    <div class="nav-wrap">
      <div class="brand">
        <span class="bars"><span></span><span></span><span></span></span>
      </div>
      <nav class="links">
        <a href="?page=home" class="nav-link<?= $page === 'home' ? ' active' : '' ?>">Home</a>
        <a href="?page=events" class="nav-link<?= $page === 'events' ? ' active' : '' ?>">Events</a>
        <a href="?page=service" class="nav-link<?= $page === 'service' ? ' active' : '' ?>">Service</a>
        <a href="?page=contact" class="nav-link<?= $page === 'contact' ? ' active' : '' ?>">Contact</a>
        <?php if (isset($_SESSION['user_id'])): ?>
        <a href="?page=my_bookings" class="nav-link<?= $page === 'my_bookings' ? ' active' : '' ?>">My Bookings</a>
        <?php endif; ?>
      </nav>
      <div class="nav-right">
          <?php if (isset($_SESSION['user_id'])): ?>
            <div class="login">👤 <?= htmlspecialchars(lastName($_SESSION['user_name'] ?? 'User')) ?></div>
            <a href="?page=home&logout=1" class="login" style="font-size:12px;color:#999">Logout</a>
          <?php else: ?>
            <a href="?page=signin" class="login">👤 Login</a>
          <?php endif; ?>
        <a href="?page=booking" class="book-btn">BOOK NOW</a>
      </div>
    </div>
  </header>
/* ==========================================================================
   APP LOGIC & INTERACTIONS FOR NETLINKPRO
   ========================================================================== */

document.addEventListener("DOMContentLoaded", () => {
    
    // --- 1. LIGHT/DARK THEME TOGGLER ---
    const themeToggleBtn = document.getElementById("theme-toggle");
    const htmlElement = document.documentElement;

    // Load theme preference from localStorage or default to system preference
    const savedTheme = localStorage.getItem("theme");
    const systemPrefersDark = window.matchMedia("(prefers-color-scheme: dark)").matches;

    if (savedTheme) {
        htmlElement.setAttribute("data-theme", savedTheme);
    } else {
        htmlElement.setAttribute("data-theme", systemPrefersDark ? "dark" : "light");
    }

    themeToggleBtn.addEventListener("click", () => {
        const currentTheme = htmlElement.getAttribute("data-theme");
        const newTheme = currentTheme === "dark" ? "light" : "dark";
        
        htmlElement.setAttribute("data-theme", newTheme);
        localStorage.setItem("theme", newTheme);
    });


    // --- 2. MOBILE MENU NAVBAR TOGGLE ---
    const mobileToggle = document.getElementById("mobile-toggle");
    const navMenu = document.getElementById("nav-menu");

    mobileToggle.addEventListener("click", () => {
        mobileToggle.classList.toggle("active");
        navMenu.classList.toggle("active");
    });

    // Close menu when clicking a link
    document.querySelectorAll(".nav-link").forEach(link => {
        link.addEventListener("click", () => {
            mobileToggle.classList.remove("active");
            navMenu.classList.remove("active");
        });
    });


    // --- 3. SCROLLSPY (ACTIVE LINK ON SCROLL) ---
    const sections = document.querySelectorAll("section[id]");
    const navLinks = document.querySelectorAll(".nav-link");

    const scrollSpyOptions = {
        root: null,
        rootMargin: "0px -40% -60% 0px",
        threshold: 0
    };

    const scrollSpyCallback = (entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const id = entry.target.getAttribute("id");
                navLinks.forEach(link => {
                    link.classList.remove("active");
                    if (link.getAttribute("href") === `#${id}`) {
                        link.classList.add("active");
                    }
                });
            }
        });
    };

    const observer = new IntersectionObserver(scrollSpyCallback, scrollSpyOptions);
    sections.forEach(section => observer.observe(section));


    // --- 4. INTERACTIVE NETWORK NODE CANVAS ANIMATION ---
    const canvas = document.getElementById("network-canvas");
    const ctx = canvas.getContext("2d");

    let animationFrameId;
    let points = [];
    const mouse = { x: null, y: null, radius: 180 };

    // Resize Canvas to fit container/viewport
    function resizeCanvas() {
        const parent = canvas.parentElement;
        canvas.width = parent.clientWidth;
        canvas.height = parent.clientHeight;
        initPoints();
    }

    // Interactive Mouse Tracking
    window.addEventListener("mousemove", (e) => {
        // Adjust client coordinates based on scroll offset
        const rect = canvas.getBoundingClientRect();
        mouse.x = e.clientX - rect.left;
        mouse.y = e.clientY - rect.top;
    });

    window.addEventListener("mouseleave", () => {
        mouse.x = null;
        mouse.y = null;
    });

    class NetworkPoint {
        constructor(x, y) {
            this.x = x;
            this.y = y;
            // Velocity
            this.vx = (Math.random() - 0.5) * 0.6;
            this.vy = (Math.random() - 0.5) * 0.6;
            this.radius = Math.random() * 2 + 1.5;
        }

        draw() {
            // Get colors from CSS custom properties dynamically
            const theme = htmlElement.getAttribute("data-theme");
            ctx.fillStyle = theme === "dark" ? "rgba(99, 102, 241, 0.7)" : "rgba(26, 60, 143, 0.4)";
            ctx.beginPath();
            ctx.arc(this.x, this.y, this.radius, 0, Math.PI * 2);
            ctx.fill();
        }

        update() {
            this.x += this.vx;
            this.y += this.vy;

            // Bounce off edges
            if (this.x < 0 || this.x > canvas.width) this.vx = -this.vx;
            if (this.y < 0 || this.y > canvas.height) this.vy = -this.vy;

            // Mouse interaction push
            if (mouse.x != null && mouse.y != null) {
                let dx = this.x - mouse.x;
                let dy = this.y - mouse.y;
                let dist = Math.sqrt(dx * dx + dy * dy);
                if (dist < mouse.radius) {
                    const force = (mouse.radius - dist) / mouse.radius;
                    // Push point away slightly
                    this.x += (dx / dist) * force * 1.5;
                    this.y += (dy / dist) * force * 1.5;
                }
            }
        }
    }

    function initPoints() {
        points = [];
        // Choose point density based on screen width
        const densityMultiplier = canvas.width < 768 ? 0.025 : 0.05;
        const totalPoints = Math.min(100, Math.floor((canvas.width * canvas.height) / 14000) * densityMultiplier);
        
        for (let i = 0; i < totalPoints; i++) {
            const x = Math.random() * canvas.width;
            const y = Math.random() * canvas.height;
            points.push(new NetworkPoint(x, y));
        }
    }

    function drawLines() {
        const theme = htmlElement.getAttribute("data-theme");
        const lineColor = theme === "dark" ? "99, 102, 241" : "26, 60, 143";
        const maxDist = 120;

        for (let i = 0; i < points.length; i++) {
            for (let j = i + 1; j < points.length; j++) {
                const p1 = points[i];
                const p2 = points[j];
                const dx = p1.x - p2.x;
                const dy = p1.y - p2.y;
                const dist = Math.sqrt(dx * dx + dy * dy);

                if (dist < maxDist) {
                    const alpha = (1 - dist / maxDist) * (theme === "dark" ? 0.15 : 0.1);
                    ctx.strokeStyle = `rgba(${lineColor}, ${alpha})`;
                    ctx.lineWidth = 1;
                    ctx.beginPath();
                    ctx.moveTo(p1.x, p1.y);
                    ctx.lineTo(p2.x, p2.y);
                    ctx.stroke();
                }
            }

            // Draw line to mouse
            if (mouse.x != null && mouse.y != null) {
                const p1 = points[i];
                const dx = p1.x - mouse.x;
                const dy = p1.y - mouse.y;
                const dist = Math.sqrt(dx * dx + dy * dy);
                if (dist < mouse.radius) {
                    const alpha = (1 - dist / mouse.radius) * (theme === "dark" ? 0.35 : 0.2);
                    ctx.strokeStyle = `rgba(${lineColor}, ${alpha})`;
                    ctx.lineWidth = 1.2;
                    ctx.beginPath();
                    ctx.moveTo(p1.x, p1.y);
                    ctx.lineTo(mouse.x, mouse.y);
                    ctx.stroke();
                }
            }
        }
    }

    function animateNetwork() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        
        points.forEach(point => {
            point.update();
            point.draw();
        });
        
        drawLines();
        animationFrameId = requestAnimationFrame(animateNetwork);
    }

    resizeCanvas();
    animateNetwork();
    window.addEventListener("resize", resizeCanvas);


    // --- 5. INTERACTIVE PLATFORM ESTIMATOR ---
    const nodesSlider = document.getElementById("nodes-slider");
    if (nodesSlider) {
        const nodesValue = document.getElementById("nodes-value");
        const cctvSlider = document.getElementById("cctv-slider");
        const cctvValue = document.getElementById("cctv-value");
        const wifiSlider = document.getElementById("wifi-slider");
        const wifiValue = document.getElementById("wifi-value");

        const addonFirewall = document.getElementById("addon-firewall");
        const addonCabling = document.getElementById("addon-cabling");
        const addonAMC = document.getElementById("addon-amc");

        const estimatorTotal = document.getElementById("estimator-total");
        const estimatorCta = document.getElementById("estimator-cta");

        const calculateEstimate = () => {
            const nodes = parseInt(nodesSlider.value);
            const cctv = parseInt(cctvSlider.value);
            const wifi = parseInt(wifiSlider.value);

            // Update Slider value displays
            nodesValue.textContent = nodes.toLocaleString('en-IN');
            cctvValue.textContent = cctv.toLocaleString('en-IN');
            wifiValue.textContent = wifi;

            // MLM Math Config (in INR)
            const valNodes = 15000 + Math.max(0, nodes - 1000) * 2;
            const valCctv = 5000 + Math.max(0, cctv - 10000) * 0.10;
            const valWifi = wifi * 3000;
            
            let valAddons = 0;
            if (addonFirewall.checked) valAddons += 12000;
            if (addonCabling.checked) valAddons += 8000;
            if (addonAMC.checked) valAddons += 10000;

            const subtotal = valNodes + valCctv + valWifi + valAddons;

            const lowRange = Math.round((subtotal * 0.9) / 1000) * 1000;
            const highRange = Math.round((subtotal * 1.1) / 1000) * 1000;

            const formatter = new Intl.NumberFormat('en-IN', {
                style: 'currency',
                currency: 'INR',
                maximumFractionDigits: 0
            });

            estimatorTotal.textContent = `${formatter.format(lowRange)} - ${formatter.format(highRange)}`;

            const bdNodes = document.getElementById("breakdown-nodes-val");
            const bdCctv = document.getElementById("breakdown-cctv-val");
            const bdWifi = document.getElementById("breakdown-wifi-val");
            const bdAddons = document.getElementById("breakdown-addons-val");
            const bdTotal = document.getElementById("breakdown-total-val");

            if (bdNodes) bdNodes.textContent = formatter.format(valNodes);
            if (bdCctv) bdCctv.textContent = formatter.format(valCctv);
            if (bdWifi) bdWifi.textContent = formatter.format(valWifi);
            if (bdAddons) bdAddons.textContent = formatter.format(valAddons);
            if (bdTotal) bdTotal.textContent = formatter.format(subtotal);

            const progressCircle = document.querySelector(".estimator-gauge .progress-circle");
            const pctVal = document.getElementById("gauge-percentage");
            if (progressCircle) {
                const minBudget = 23000;
                const maxBudget = 212000;
                const pct = Math.min(100, Math.max(0, ((subtotal - minBudget) / (maxBudget - minBudget)) * 100));
                
                const circumference = 251.2;
                const offset = circumference - (pct / 100) * circumference;
                progressCircle.style.strokeDashoffset = offset;
                
                if (pctVal) pctVal.textContent = `${Math.round(pct)}%`;
            }
        };

        // Attach Listeners
        [nodesSlider, cctvSlider, wifiSlider].forEach(slider => {
            slider.addEventListener("input", calculateEstimate);
        });

        [addonFirewall, addonCabling, addonAMC].forEach(checkbox => {
            checkbox.addEventListener("change", calculateEstimate);
        });

        // Run initial computation
        calculateEstimate();

        // CTA redirect customization
        estimatorCta.addEventListener("click", () => {
            const nodes = parseInt(nodesSlider.value).toLocaleString('en-IN');
            const cctv = parseInt(cctvSlider.value).toLocaleString('en-IN');
            const wifi = wifiSlider.value;
            const messageBox = document.getElementById("contact-message");
            
            let message = `I planned an MLM platform setup on your tool. My requirement profile:\n- Active Distributors: ${nodes}\n- Monthly Transactions: ${cctv}\n- Integrated Gateways: ${wifi}\nAdd-ons requested: `;
            const addons = [];
            if (addonFirewall.checked) addons.push("Distributor Mobile App (iOS/Android)");
            if (addonCabling.checked) addons.push("E-Commerce & PV-BV Store");
            if (addonAMC.checked) addons.push("Enterprise Analytics & BI Reporting");
            
            message += addons.length > 0 ? addons.join(", ") : "None";
            messageBox.value = message;
            
            messageBox.dispatchEvent(new Event('input', { bubbles: true }));
        });
    }



    // --- 6. SERVICES DETAILS MODAL WINDOWS ---
    const servicesData = {
        network: {
            title: "MLM Compensation Engines",
            desc: "NetLinkPro designs and deploys custom mathematical compensation engines with 100% calculation accuracy. Whether you run a simple binary or a hybrid multi-matrix plan, our system handles complex depth rules automatically.",
            bullets: [
                "Supported plans: Binary, Unilevel, Matrix, Board, Generation, Hybrid",
                "Real-time PV/BV calculations on member purchase events",
                "Configurable capping, flash-out, and compression logic",
                "Custom rank advancement and sponsor bonus rules",
                "Simulated system dry-runs to stress-test commission payouts"
            ]
        },
        wifi: {
            title: "Genealogy Downline Tree",
            desc: "Distributors need clear visualization to manage and motivate their downlines. Our tree structures support millions of nodes with quick search indexing and fluid animations.",
            bullets: [
                "Interactive graphical genealogy chart with drag-zoom support",
                "Direct sponsor vs. placement tree view filters",
                "Instant search bar with member ID, username, or rank",
                "Quick-view popups showing sponsor details, current PV/BV, and tier",
                "Exportable member structure lists for Excel reporting"
            ]
        },
        cctv: {
            title: "Replicated Member Portals",
            desc: "Give every distributor a personal marketing presence. Replicated portals are deployed in subdomains or custom domains to capture leads and drive product sales.",
            bullets: [
                "Instant sub-domain setup (e.g., username.yourcompany.com)",
                "Personalized sales funnels and contact capture forms",
                "Distributor dashboard tracking web traffic, leads, and earnings",
                "Integrated shopping cart with automatic member credit tracking",
                "Multi-language support for international operations"
            ]
        },
        cabling: {
            title: "Commission & Payout Engine",
            desc: "Accuracy is non-negotiable when dealing with finance. Our engine computes complex commission schedules instantly and manages member digital wallets.",
            bullets: [
                "Dynamic multi-currency wallet support with tax/admin fee deduction",
                "Batch payout approvals with CSV exports for banks",
                "Automatic payout gate triggers (Stripe, UPI, PayPal, USDT)",
                "Instant transfer ledger reporting for audit transparency",
                "Support for chargebacks and purchase points reversals"
            ]
        },
        support: {
            title: "E-Commerce & PV-BV Store Integration",
            desc: "Combine MLM with retail e-commerce. Enable members to purchase products at distributor prices and assign points volume directly to downlines.",
            bullets: [
                "Full e-commerce store with product categories and reviews",
                "Auto-ship / monthly subscription scheduling for members",
                "PV/BV volume tags assigned individually per product variant",
                "Retail vs. Distributor tiered pricing catalogs",
                "Sync APIs for Shopify, WooCommerce, and Magento stores"
            ]
        },
        cloud: {
            title: "Distributor CRM & Training Platform",
            desc: "Provide your distributors with the digital toolset required to build their business. Track leads, run campaigns, and educate members.",
            bullets: [
                "Distributor lead manager with status stages",
                "Automated email/SMS drip campaigns for lead follow-up",
                "Knowledge Base and Video Training portals for member onboarding",
                "Promotional media assets repository (banners, videos, PDFs)",
                "Support ticket desk connecting distributors with corporate help"
            ]
        }
    };

    const modalOverlay = document.getElementById("modal-overlay");
    const serviceModal = document.getElementById("service-modal");
    const modalClose = document.getElementById("modal-close");
    const modalBody = document.getElementById("modal-body");

    function openModal(serviceKey) {
        const data = servicesData[serviceKey];
        if (!data) return;

        let bulletsHtml = "";
        data.bullets.forEach(bullet => {
            bulletsHtml += `
                <div class="modal-feature-item">
                    <span class="modal-feature-bullet">✓</span>
                    <span>${bullet}</span>
                </div>
            `;
        });

        modalBody.innerHTML = `
            <h3>${data.title}</h3>
            <p>${data.desc}</p>
            <h4>Key Features & Integrations:</h4>
            <div class="modal-features-list">
                ${bulletsHtml}
            </div>
            <a href="#contact" class="btn-primary-gradient" style="margin-top: 30px; display: inline-flex;" id="modal-cta">Consult with an MLM Architect</a>
        `;

        modalOverlay.style.display = "flex";
        setTimeout(() => {
            modalOverlay.classList.add("active");
        }, 10);

        // ... rest unchanged
        document.getElementById("modal-cta").addEventListener("click", () => {
            closeModal();
        });
    }

    function closeModal() {
        modalOverlay.classList.remove("active");
        setTimeout(() => {
            modalOverlay.style.display = "none";
        }, 300);
    }

    // Attach card click handlers
    document.querySelectorAll(".service-card").forEach(card => {
        card.addEventListener("click", () => {
            const key = card.getAttribute("data-service");
            openModal(key);
        });
    });

    modalClose.addEventListener("click", closeModal);
    modalOverlay.addEventListener("click", (e) => {
        if (e.target === modalOverlay) closeModal();
    });


    // --- 7. CONTACT FORM VALIDATIONS & ACTIONS ---
    const contactForm = document.getElementById("contact-form");
    const formSuccess = document.getElementById("form-success");
    const successReset = document.getElementById("success-reset");

    const inputName = document.getElementById("contact-name");
    const inputEmail = document.getElementById("contact-email");
    const inputPhone = document.getElementById("contact-phone");
    const inputMessage = document.getElementById("contact-message");

    // Float Label Helper (Ensure active state styling on autocomplete / load)
    const allFormInputs = [inputName, inputEmail, inputPhone, inputMessage];
    allFormInputs.forEach(input => {
        input.addEventListener("input", () => {
            if (input.value.trim() !== "") {
                input.classList.add("has-content");
            } else {
                input.classList.remove("has-content");
            }
        });
    });

    function validateEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email.toLowerCase());
    }

    function validatePhone(phone) {
        // Broad validation for Indian mobile/landline formats
        const re = /^[+]?[\d\s-]{10,14}$/;
        return re.test(phone);
    }

    function checkInput(input, validationFn) {
        const parent = input.parentElement;
        const value = input.value.trim();
        let isValid = value !== "";

        if (isValid && validationFn) {
            isValid = validationFn(value);
        }

        if (!isValid) {
            parent.classList.add("invalid");
            return false;
        } else {
            parent.classList.remove("invalid");
            return true;
        }
    }

    // Remove invalid outline dynamically as user edits
    allFormInputs.forEach(input => {
        input.addEventListener("keyup", () => {
            const parent = input.parentElement;
            if (parent.classList.contains("invalid")) {
                if (input === inputEmail) {
                    if (validateEmail(input.value.trim())) parent.classList.remove("invalid");
                } else if (input === inputPhone) {
                    if (validatePhone(input.value.trim())) parent.classList.remove("invalid");
                } else {
                    if (input.value.trim() !== "") parent.classList.remove("invalid");
                }
            }
        });
    });

    contactForm.addEventListener("submit", (e) => {
        e.preventDefault();

        // Perform fields checks
        const isNameValid = checkInput(inputName);
        const isEmailValid = checkInput(inputEmail, validateEmail);
        const isPhoneValid = checkInput(inputPhone, validatePhone);
        const isMessageValid = checkInput(inputMessage);

        if (isNameValid && isEmailValid && isPhoneValid && isMessageValid) {
            const submitBtn = document.getElementById("submit-btn");
            submitBtn.classList.add("loading");
            submitBtn.disabled = true;

            // Mock submission delay (API call simulation)
            setTimeout(() => {
                submitBtn.classList.remove("loading");
                submitBtn.disabled = false;
                
                // Show Success Screen
                formSuccess.style.display = "flex";
                contactForm.style.opacity = "0";
            }, 1800);
        }
    });

    successReset.addEventListener("click", () => {
        contactForm.reset();
        allFormInputs.forEach(input => input.classList.remove("has-content"));
        formSuccess.style.display = "none";
        contactForm.style.opacity = "1";
    });

    // --- 8. CARD MOUSE SPOTLIGHT EFFECTS ---
    const spotlightCards = document.querySelectorAll(".service-card, .why-card, .estimator-card, .contact-form-card, .method-card");
    spotlightCards.forEach(card => {
        card.addEventListener("mousemove", (e) => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            card.style.setProperty("--mouse-x", `${x}px`);
            card.style.setProperty("--mouse-y", `${y}px`);
        });
    });

    // --- 9. SCROLL REVEAL TRIGGERS ---
    const revealElements = document.querySelectorAll(".reveal, .reveal-left, .reveal-right");
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add("active");
                observer.unobserve(entry.target);
            }
        });
    }, {
        root: null,
        threshold: 0.1,
        rootMargin: "0px"
    });
    revealElements.forEach(el => revealObserver.observe(el));

    // --- 10. ANIMATED STATS COUNTER ---
    const statNumbers = document.querySelectorAll(".stat-number");
    const statsObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const target = entry.target;
                const targetVal = target.getAttribute("data-target");
                if (!targetVal) return;

                if (targetVal.includes("/")) {
                    target.textContent = targetVal;
                    observer.unobserve(target);
                    return;
                }

                const matches = targetVal.match(/^([0-9.]+)(.*)$/);
                if (!matches) {
                    target.textContent = targetVal;
                    observer.unobserve(target);
                    return;
                }
                const cleanVal = parseFloat(matches[1]);
                const suffix = matches[2];

                let currentVal = 0;
                const duration = 1600; // 1.6 seconds
                const frameRate = 1000 / 60; // 60fps
                const totalFrames = Math.round(duration / frameRate);
                const increment = cleanVal / totalFrames;

                let frame = 0;
                const counter = setInterval(() => {
                    frame++;
                    currentVal += increment;
                    if (frame >= totalFrames) {
                        target.textContent = targetVal;
                        clearInterval(counter);
                    } else {
                        let formatted = Math.floor(currentVal);
                        if (cleanVal % 1 !== 0) formatted = currentVal.toFixed(1);
                        target.textContent = `${formatted}${suffix}`;
                    }
                }, frameRate);

                observer.unobserve(target);
            }
        });
    }, { threshold: 0.5 });

    statNumbers.forEach(num => {
        if (!num.getAttribute("data-target")) {
            num.setAttribute("data-target", num.textContent.trim());
        }
        statsObserver.observe(num);
    });

    // --- 11. FAQ ACCORDION TOGGLING ---
    const faqItems = document.querySelectorAll(".faq-item");
    faqItems.forEach(item => {
        const question = item.querySelector(".faq-question");
        if (question) {
            question.addEventListener("click", () => {
                faqItems.forEach(otherItem => {
                    if (otherItem !== item && otherItem.classList.contains("active")) {
                        otherItem.classList.remove("active");
                    }
                });
                item.classList.toggle("active");
            });
        }
    });
});

// assets/js/script.js

// Function to create floating hearts
function createFloatingHeart(x, y) {
    const heart = document.createElement('div');
    heart.className = 'floating-heart';
    heart.textContent = '❤️';
    heart.style.left = x + 'px';
    heart.style.top = y + 'px';
    
    document.body.appendChild(heart);
    
    // Remove the element after animation completes
    setTimeout(() => {
        heart.remove();
    }, 2000);
}

// Function to show toast notification
function showToastNotification(message) {
    console.log('Showing toast:', message);
    
    const toast = document.createElement('div');
    toast.className = 'toast-notification';
    toast.textContent = message;
    toast.style.position = 'fixed';
    toast.style.bottom = '2rem';
    toast.style.left = '50%';
    toast.style.transform = 'translateX(-50%)';
    toast.style.zIndex = '9999';
    toast.style.opacity = '1';
    
    document.body.appendChild(toast);
    console.log('Toast element added to DOM');
    
    // Auto hide after 3 seconds
    setTimeout(() => {
        console.log('Hiding toast');
        toast.classList.add('hide');
        setTimeout(() => {
            toast.remove();
            console.log('Toast removed from DOM');
        }, 300);
    }, 3000);
}

// Function to share to friend
function shareToFriend(e) {
    e.preventDefault();
    e.stopPropagation();
    
    // Get button element
    const button = e.target.closest('button');
    if (!button) {
        console.error('Button tidak ditemukan');
        return;
    }
    
    // Get card element (closest parent with data-caption)
    const card = button.closest('[data-caption]');
    if (!card) {
        console.error('Card tidak ditemukan');
        return;
    }
    
    const caption = card.dataset.caption;
    const currentUrl = window.location.href;
    
    // Create share link with caption
    const shareLink = currentUrl + (currentUrl.includes('?') ? '&' : '?') + 'meme=' + encodeURIComponent(caption);
    
    console.log('Share link:', shareLink);
    
    // Copy to clipboard
    navigator.clipboard.writeText(shareLink).then(() => {
        console.log('Clipboard copy successful');
        showToastNotification('✓ Link dicopy! Siap share ke teman!');
    }).catch((err) => {
        console.log('Clipboard copy failed, using fallback:', err);
        // Fallback: select and copy
        const textArea = document.createElement('textarea');
        textArea.value = shareLink;
        textArea.style.position = 'fixed';
        textArea.style.left = '-999999px';
        document.body.appendChild(textArea);
        textArea.select();
        try {
            document.execCommand('copy');
            console.log('Fallback copy successful');
            showToastNotification('✓ Link dicopy! Siap share ke teman!');
        } catch (e) {
            console.error('Fallback copy failed:', e);
            showToastNotification('⚠ Gagal copy link, coba lagi!');
        }
        document.body.removeChild(textArea);
    });
}

document.addEventListener('DOMContentLoaded', async () => {
    
    // Load likes dari localStorage saat halaman load
    loadLikesFromStorage();
    
    // Load cats from API
    try {
        const response = await fetch('/assets/api/cats.php');
        const result = await response.json();
        
        if (result.success && result.data) {
            console.log('Loaded ' + result.data.length + ' cats from API');
        }
    } catch (err) {
        console.log('Cats loaded from static config');
    }
    
    // Like Button dengan API
    const likeBtns = document.querySelectorAll('.like-btn');
    
    likeBtns.forEach(btn => {
        btn.addEventListener('click', async function(e) {
            e.preventDefault();
            
            // Gunakan caption (judul meme) sebagai identifier
            const caption = this.dataset.caption;
            const countEl = this.parentElement.querySelector('.like-count');
            let currentCount = parseInt(countEl.textContent);
            
            // Animasi langsung (tidak disable button)
            this.style.transform = 'scale(1.2)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 200);
            
            // Create floating heart animation
            const rect = this.getBoundingClientRect();
            const buttonCenterX = rect.left + rect.width / 2;
            const buttonCenterY = rect.top + rect.height / 2;
            
            // Create single heart
            createFloatingHeart(buttonCenterX - 12, buttonCenterY);
            
            // Update count LANGSUNG (optimistic update)
            const newCount = currentCount + 1;
            countEl.textContent = newCount;
            
            // Simpan ke localStorage dengan caption sebagai key
            saveLikeToStorage(caption, newCount);
            
            // Call API di background (tidak blocking & tidak disable button)
            fetch('/assets/api/likes.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: caption})
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    // Update dengan value dari server (jika berbeda)
                    countEl.textContent = data.likes;
                    saveLikeToStorage(caption, data.likes);
                }
            })
            .catch(err => {
                console.log('Like saved locally (server unreachable)');
                // Tetap simpan di localStorage, tidak usah revert
            });
        });
    });
    
    // Smooth Scroll untuk anchor link
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if(target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
});

// Function untuk refresh gambar di card tertentu
async function refreshCardImage(button) {
    try {
        // Disable button saat loading
        button.disabled = true;
        button.style.opacity = '0.6';
        
        // Get the card container
        const card = button.closest('[data-caption]');
        if (!card) {
            throw new Error('Card tidak ditemukan');
        }
        
        // Show loading spinner
        const loadingSpinner = card.querySelector('.loading-spinner');
        if (loadingSpinner) {
            loadingSpinner.classList.add('active');
        }
        
        // Get caption (judul meme yang tidak berubah)
        const caption = card.dataset.caption;
        
        // Fetch new image from API
        const response = await fetch('/assets/api/cats.php');
        const result = await response.json();
        
        if (!result.success || !result.data || result.data.length === 0) {
            throw new Error('Gagal mendapatkan gambar baru dari API');
        }
        
        // Get random image
        const newImage = result.data[Math.floor(Math.random() * result.data.length)];
        const newImageUrl = newImage.url;
        
        // Update image in card
        const img = card.querySelector('img');
        if (img) {
            // Wait for image to load before hiding spinner
            img.onload = () => {
                if (loadingSpinner) {
                    loadingSpinner.classList.remove('active');
                }
                // Re-enable button
                button.disabled = false;
                button.style.opacity = '1';
            };
            
            img.onerror = () => {
                if (loadingSpinner) {
                    loadingSpinner.classList.remove('active');
                }
                // Re-enable button
                button.disabled = false;
                button.style.opacity = '1';
                alert('Gagal memuat gambar');
            };
            
            img.src = newImageUrl;
        }
        
        // NOTE: Download button tidak perlu di-update lagi
        // Karena setiap kali klik download, otomatis ambil dari gambar yang sedang ditampilkan
        
        // NOTE: Like counter TIDAK direset karena berdasarkan caption (judul)
        // Semua gambar dengan caption sama akan share like counter yang sama
        
    } catch (error) {
        console.error('Error refreshing card image:', error);
        
        // Hide loading spinner on error
        const card = button.closest('[data-caption]');
        if (card) {
            const loadingSpinner = card.querySelector('.loading-spinner');
            if (loadingSpinner) {
                loadingSpinner.classList.remove('active');
            }
        }
        
        button.disabled = false;
        button.style.opacity = '1';
        alert('Gagal refresh gambar: ' + error.message);
    }
}

// Function untuk download meme langsung dari card menggunakan CANVAS
async function downloadMemeAuto(event) {
    event.preventDefault();
    
    // Get the download button
    const btn = event.target.closest('.download-btn');
    if (!btn) return;
    
    // Get the card container
    const card = btn.closest('[data-caption]');
    if (!card) {
        alert('Gagal menemukan card');
        return;
    }
    
    // Get current image element dan caption
    const img = card.querySelector('img');
    const caption = card.dataset.caption;
    const filename = caption.replace(/\s+/g, '_') + '.jpg';
    
    if (!img) {
        alert('Gagal menemukan gambar');
        return;
    }
    if (!caption) {
        alert('Gagal menemukan caption');
        return;
    }
    
    // Show loading spinner on card
    const loadingSpinner = card.querySelector('.loading-spinner');
    if (loadingSpinner) {
        loadingSpinner.classList.add('active');
    }
    
    // Show loading state on button
    const originalInnerHTML = btn.innerHTML;
    btn.disabled = true;
    btn.style.opacity = '0.6';
    
    try {
        // Get image URL dari card (bisa Unsplash atau sumber apapun)
        const imageUrl = img.src;
        
        // Fetch gambar dari PROXY untuk dapat CORS headers yang benar
        const proxyUrl = '/assets/api/proxy-image.php?url=' + encodeURIComponent(imageUrl);
        const imgBlob = await fetch(proxyUrl).then(r => r.blob());
        
        if (!imgBlob || imgBlob.size === 0) {
            throw new Error('Proxy tidak mengembalikan gambar');
        }
        
        // Convert blob to object URL
        const objectUrl = window.URL.createObjectURL(imgBlob);
        
        // Create canvas
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        
        // Set canvas size (square like card)
        const size = 550; // Square canvas
        canvas.width = size;
        canvas.height = size;
        
        // Load image dari objectUrl (sudah punya CORS headers dari proxy)
        const image = new Image();
        image.crossOrigin = 'anonymous'; // Aman karena dari proxy dengan CORS
        
        await new Promise((resolve, reject) => {
            image.onload = resolve;
            image.onerror = () => reject(new Error('Gagal load gambar dari proxy'));
            image.src = objectUrl;
        });
        
        // Draw image ke canvas (center crop to square)
        const imgWidth = image.width;
        const imgHeight = image.height;
        
        if (!imgWidth || !imgHeight) {
            throw new Error('Gambar tidak ter-load dengan benar');
        }
        
        const squareSize = Math.min(imgWidth, imgHeight);
        const offsetX = (imgWidth - squareSize) / 2;
        const offsetY = (imgHeight - squareSize) / 2;
        
        ctx.drawImage(image, offsetX, offsetY, squareSize, squareSize, 0, 0, size, size);
        
        // Clean up object URL
        window.URL.revokeObjectURL(objectUrl);
        
        // Draw caption text di atas gambar (match CSS card styling)
        const captionText = caption.toUpperCase();
        const fontSize = Math.floor(size / 16); // Match card text size
        const lineHeight = fontSize + 8;
        
        // Use Fredoka font 900 (font-black) like CSS card
        ctx.font = `900 ${fontSize}px 'Fredoka', 'Courier New', cursive, monospace`;
        ctx.fillStyle = 'white';
        ctx.strokeStyle = 'black';
        ctx.lineWidth = 3.5; // Extra thick stroke for better visibility
        ctx.textAlign = 'center';
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        
        // Wrap text - max 3 kata per baris
        const words = captionText.split(' ');
        let lines = [];
        let currentLine = '';
        let wordCount = 0;
        
        words.forEach(word => {
            if (wordCount >= 3) {
                if (currentLine) lines.push(currentLine);
                currentLine = word;
                wordCount = 1;
            } else {
                const testLine = currentLine + (currentLine ? ' ' : '') + word;
                currentLine = testLine;
                wordCount++;
            }
        });
        if (currentLine) lines.push(currentLine);
        
        // Position caption at bottom (overlay) - match bottom-[10%] in CSS 
        const textAreaY = size * 0.90;
        const totalHeight = lines.length * lineHeight;
        const startY = Math.max(textAreaY - (totalHeight / 2), size * 0.65);
        
        // Draw text dengan styling match CSS card
        lines.forEach((line, index) => {
            const y = startY + (index * lineHeight);
            
            // Apply -rotate-2 effect (approximate with slight offset tilt)
            const tiltOffset = index * 1.2; // slight tilt
            const ax = (size / 2) + tiltOffset;
            
            // Save context untuk rotate
            ctx.save();
            ctx.translate(ax, y);
            ctx.rotate(-2 * Math.PI / 180); // -2 degrees rotation
            ctx.translate(-ax, -y);
            
            // Draw multiple shadows (match CSS text-shadow exactly)
            // text-shadow: rgb(0,0,0) 3px 3px 0px, rgb(0,0,0) -1px -1px 0px, 1px -1px 0px, -1px 1px 0px
            ctx.fillStyle = '#000000';
            ctx.fillText(line, ax + 3, y + 3); // 3px 3px shadow
            ctx.fillText(line, ax - 1, y - 1); // -1px -1px shadow
            ctx.fillText(line, ax + 1, y - 1); // 1px -1px shadow
            ctx.fillText(line, ax - 1, y + 1); // -1px 1px shadow
            
            // Draw thick stroke outline
            ctx.strokeStyle = '#000000';
            ctx.lineWidth = 3.5;
            ctx.strokeText(line, ax, y);
            
            // Draw main white text
            ctx.fillStyle = 'white';
            ctx.fillText(line, ax, y);
            
            ctx.restore();
        });
        
        // Draw cat icon in top right corner (medium circle) - match floating button style
        const catIconSize = 70;
        const catIconX = size - catIconSize / 2 - 10;
        const catIconY = catIconSize / 2 + 10;
        const iconRadius = catIconSize / 2;
        
        // Draw golden gradient circle (match donation button)
        const catGradient = ctx.createLinearGradient(catIconX - iconRadius, catIconY - iconRadius, catIconX + iconRadius, catIconY + iconRadius);
        catGradient.addColorStop(0, '#FFD700');
        catGradient.addColorStop(1, '#FFA500');
        ctx.fillStyle = catGradient;
        ctx.beginPath();
        ctx.arc(catIconX, catIconY, iconRadius, 0, Math.PI * 2);
        ctx.fill();
        
        // Draw black border (thick)
        ctx.strokeStyle = '#1e1e1e';
        ctx.lineWidth = 7;
        ctx.beginPath();
        ctx.arc(catIconX, catIconY, iconRadius, 0, Math.PI * 2);
        ctx.stroke();
        
        // Draw lucide cat icon (exact replica of donation button SVG)
        ctx.strokeStyle = '#1e1e1e';
        ctx.lineWidth = 4.8;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.fillStyle = 'none';
        
        const cx = catIconX;
        const cy = catIconY;
        const s = 2.2; // Scale factor from SVG coordinates (larger)
        
        // Convert SVG point (x, y) to canvas: (cx + (x-12)*s, cy + (y-12)*s)
        // Main cat body path from lucide SVG
        ctx.beginPath();
        ctx.moveTo(cx + (12 - 12) * s, cy + (5 - 12) * s); // M12 5
        
        // c.67 0 1.35.09 2 .26
        ctx.bezierCurveTo(
          cx + (12.67 - 12) * s, cy + (5 - 12) * s,
          cx + (13.35 - 12) * s, cy + (5.09 - 12) * s,
          cx + (14 - 12) * s, cy + (5.26 - 12) * s
        );
        
        // 1.78-2 5.03-2.84 6.42-2.26
        ctx.bezierCurveTo(
          cx + (15.78 - 12) * s, cy + (3.26 - 12) * s,
          cx + (19.03 - 12) * s, cy + (2.42 - 12) * s,
          cx + (20.42 - 12) * s, cy + (3 - 12) * s
        );
        
        // 1.4.58-.42 7-.42 7
        ctx.bezierCurveTo(
          cx + (21.82 - 12) * s, cy + (3.58 - 12) * s,
          cx + (19.99 - 12) * s, cy + (10 - 12) * s,
          cx + (19.99 - 12) * s, cy + (10 - 12) * s
        );
        
        // .57 1.07 1 2.24 1 3.44
        ctx.bezierCurveTo(
          cx + (20.56 - 12) * s, cy + (11.07 - 12) * s,
          cx + (20.99 - 12) * s, cy + (12.24 - 12) * s,
          cx + (20.99 - 12) * s, cy + (13.44 - 12) * s
        );
        
        // C21 17.9 16.97 21 12 21
        ctx.bezierCurveTo(
          cx + (21 - 12) * s, cy + (17.9 - 12) * s,
          cx + (16.97 - 12) * s, cy + (21 - 12) * s,
          cx + (12 - 12) * s, cy + (21 - 12) * s
        );
        
        // s-9-3-9-7.56
        ctx.bezierCurveTo(
          cx + (7.03 - 12) * s, cy + (21 - 12) * s,
          cx + (3 - 12) * s, cy + (17.9 - 12) * s,
          cx + (3 - 12) * s, cy + (13.44 - 12) * s
        );
        
        // c0-1.25.5-2.4 1-3.44
        ctx.bezierCurveTo(
          cx + (3 - 12) * s, cy + (12.19 - 12) * s,
          cx + (3.5 - 12) * s, cy + (11.04 - 12) * s,
          cx + (4 - 12) * s, cy + (10 - 12) * s
        );
        
        // 0 0-1.89-6.42-.5-7
        ctx.bezierCurveTo(
          cx + (4 - 12) * s, cy + (10 - 12) * s,
          cx + (2.11 - 12) * s, cy + (3.58 - 12) * s,
          cx + (3.5 - 12) * s, cy + (3 - 12) * s
        );
        
        // 1.39-.58 4.72.23 6.5 2.23
        ctx.bezierCurveTo(
          cx + (4.89 - 12) * s, cy + (2.42 - 12) * s,
          cx + (8.22 - 12) * s, cy + (3.23 - 12) * s,
          cx + (10 - 12) * s, cy + (5.23 - 12) * s
        );
        ctx.stroke();
        
        // Left eye line (M8 14v.5)
        ctx.beginPath();
        ctx.moveTo(cx + (8 - 12) * s, cy + (14 - 12) * s);
        ctx.lineTo(cx + (8 - 12) * s, cy + (14.5 - 12) * s);
        ctx.stroke();
        
        // Right eye line (M16 14v.5)
        ctx.beginPath();
        ctx.moveTo(cx + (16 - 12) * s, cy + (14 - 12) * s);
        ctx.lineTo(cx + (16 - 12) * s, cy + (14.5 - 12) * s);
        ctx.stroke();
        
        // Nose/mouth mark (M11.25 16.25h1.5L12 17l-.75-.75Z)
        ctx.beginPath();
        ctx.moveTo(cx + (11.25 - 12) * s, cy + (16.25 - 12) * s);
        ctx.lineTo(cx + (12.75 - 12) * s, cy + (16.25 - 12) * s);
        ctx.lineTo(cx + (12 - 12) * s, cy + (17 - 12) * s);
        ctx.lineTo(cx + (11.25 - 12) * s, cy + (16.25 - 12) * s);
        ctx.stroke();
        
        // Convert canvas to blob dan download
        canvas.toBlob((blob) => {
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            
            setTimeout(() => {
                window.URL.revokeObjectURL(url);
                document.body.removeChild(a);
                
                // Hide loading spinner
                if (loadingSpinner) {
                    loadingSpinner.classList.remove('active');
                }
                
                // Restore button
                btn.disabled = false;
                btn.style.opacity = '1';
                btn.innerHTML = originalInnerHTML;
            }, 100);
        }, 'image/jpeg', 0.95);
        
    } catch (error) {
        console.error('Error downloading meme:', error);
        
        // Hide loading spinner on error
        if (loadingSpinner) {
            loadingSpinner.classList.remove('active');
        }
        
        alert('Gagal download meme: ' + error.message);
        btn.disabled = false;
        btn.style.opacity = '1';
        btn.innerHTML = originalInnerHTML;
    }
}


// Fallback: html2canvas untuk download jika API tidak tersedia
async function downloadMemeWithHtml2Canvas(card, caption, btn, originalInnerHTML) {
    // Get the image container (area yang mau di-capture)
    const imageContainer = card.querySelector('.relative.w-full.aspect-square');
    
    if (!imageContainer) {
        throw new Error('Image container tidak ditemukan');
    }
    
    // Generate filename dari caption
    const filename = caption.replace(/\s+/g, '_') + '.jpg';
    
    // Buat clone untuk di-capture agar tidak mengganggu UI
    const clone = imageContainer.cloneNode(true);
    clone.style.position = 'fixed';
    clone.style.left = '-9999px';
    clone.style.top = '-9999px';
    clone.style.width = imageContainer.offsetWidth + 'px';
    clone.style.height = imageContainer.offsetHeight + 'px';
    clone.style.margin = '0';
    clone.style.padding = '0';
    clone.style.backgroundColor = 'white';
    document.body.appendChild(clone);
    
    // Tunggu gambar selesai load
    const img = clone.querySelector('img');
    if (img) {
        img.style.display = 'block';
        img.style.width = '100%';
        img.style.height = '100%';
        img.style.objectFit = 'cover';
        
        if (!img.complete) {
            await new Promise((resolve, reject) => {
                img.onload = resolve;
                img.onerror = reject;
                setTimeout(() => reject(new Error('Image timeout')), 15000);
            });
        }
    }
    
    // Capture dengan html2canvas
    const canvas = await html2canvas(clone, {
        useCORS: true,
        allowTaint: true,
        scale: 2,
        logging: false,
        imageTimeout: 0,
        removeContainer: false,
        backgroundColor: '#ffffff',
        windowWidth: clone.offsetWidth * 2,
        windowHeight: clone.offsetHeight * 2
    });
    
    // Clean up clone
    document.body.removeChild(clone);
    
    // Convert canvas to JPEG blob
    const blob = await new Promise(resolve => {
        canvas.toBlob(resolve, 'image/jpeg', 0.95);
    });
    
    if (!blob || blob.size === 0) {
        throw new Error('Gagal generate gambar dari canvas');
    }
    
    // Create download link
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    
    // Clean up
    setTimeout(() => {
        window.URL.revokeObjectURL(url);
        document.body.removeChild(a);
    }, 100);
    
    // Restore button state
    btn.disabled = false;
    btn.style.opacity = '1';
    btn.innerHTML = originalInnerHTML;
}

// Function untuk download meme dengan caption
async function downloadMemeWithCaption(imageUrl, caption, filename, buttonElement = null) {
    // Get button element - either passed parameter or from event.target
    const btn = buttonElement || event.target;
    const originalInnerHTML = btn.innerHTML;
    
    try {
        // Show loading state
        btn.disabled = true;
        btn.style.opacity = '0.6';
        btn.innerHTML = '<span style="opacity: 0.7;">Loading...</span>';
        
        // Call meme generator API
        const params = new URLSearchParams({
            image: imageUrl,
            caption: caption,
            filename: filename
        });
        
        const response = await fetch(`/assets/api/generate-meme.php?${params}`);
        
        // Check if response is JSON (error case)
        const contentType = response.headers.get('content-type');
        if (contentType && contentType.includes('application/json')) {
            const errorData = await response.json();
            throw new Error(errorData.message || 'Gagal generate meme');
        }
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        // Get the blob dari response
        const blob = await response.blob();
        
        if (blob.size === 0) {
            throw new Error('Respons kosong dari server');
        }
        
        // Create download link
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename || 'meme.jpg';
        document.body.appendChild(a);
        a.click();
        window.URL.revokeObjectURL(url);
        document.body.removeChild(a);
        
        // Restore button state
        btn.disabled = false;
        btn.style.opacity = '1';
        btn.innerHTML = originalInnerHTML;
        
    } catch (error) {
        console.error('Error downloading meme:', error);
        alert('Gagal mendownload meme: ' + error.message + '\n\nPastikan URL gambar dapat diakses.');
        btn.disabled = false;
        btn.style.opacity = '1';
        btn.innerHTML = originalInnerHTML;
    }
}

// LocalStorage functions untuk persist like count
function saveLikeToStorage(memeId, count) {
    try {
        // Ambil semua likes dari storage
        const likes = JSON.parse(localStorage.getItem('memekucing_likes') || '{}');
        // Update like untuk meme tertentu
        likes[memeId] = count;
        // Simpan kembali
        localStorage.setItem('memekucing_likes', JSON.stringify(likes));
    } catch(err) {
        console.log('Error saving like to localStorage:', err);
    }
}

function loadLikesFromStorage() {
    try {
        // Ambil semua likes dari storage
        const likes = JSON.parse(localStorage.getItem('memekucing_likes') || '{}');
        
        // Update setiap meme card dengan like count dari storage berdasarkan caption
        document.querySelectorAll('[data-caption]').forEach(card => {
            const caption = card.dataset.caption;
            if (likes[caption]) {
                const countEl = card.querySelector('.like-count');
                if (countEl) {
                    countEl.textContent = likes[caption];
                }
            }
        });
    } catch(err) {
        console.log('Error loading likes from localStorage:', err);
    }
}
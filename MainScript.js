//MainScript.js - Updated with PHP API integration by A@ron M  [2025]

// Configuration
const API_BASE_URL = 'api.php'; // Adjust this to your API endpoint

// Application State
let appState = {
    user: null,
    items: [],
    draggedItem: null,
    deleteTarget: null,
    colorTarget: null,
    shareUrl: null
};

// API Helper Functions
async function apiCall(action, data = null, method = 'GET') {
    const url = method === 'GET' && data 
        ? `${API_BASE_URL}?action=${action}&${new URLSearchParams(data)}`
        : `${API_BASE_URL}?action=${action}`;
    
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json',
        },
        credentials: 'include' // Important for sessions
    };
    
    if (method === 'POST' && data) {
        options.body = JSON.stringify(data);
    }
    
    try {
        const response = await fetch(url, options);
        const result = await response.json();
        return result;
    } catch (error) {
        console.error('API call failed:', error);
        return { success: false, message: 'Network error' };
    }
}

// Initialize app
async function initApp() {
    showWelcome();
    
    // Check if user is already logged in
    const userInfo = await apiCall('get_user_info');
    if (userInfo.success) {
        appState.user = userInfo.user;
        updateUI();
        showList();
        await loadUserItems();
    }
}

// Authentication Functions
async function register(event) {
    event.preventDefault();
    const email = document.getElementById('reg-email').value;
    const errorDiv = document.getElementById('reg-error');
    
    errorDiv.textContent = '';
    
    const result = await apiCall('register', { email }, 'POST');
    
    if (result.success) {
        errorDiv.innerHTML = '<div class="success-message">' + result.message + '</div>';
        // For demo purposes, auto-verify after 2 seconds
        setTimeout(async () => {
            // In production, user would click email verification link
            const verifyResult = await apiCall('verify', { 
                ver_code: result.ver_code, 
                password: 'demo123' 
            }, 'POST');
            
            if (verifyResult.success) {
                // Auto login
                const loginResult = await apiCall('login', { 
                    email: email, 
                    password: 'demo123' 
                }, 'POST');
                
                if (loginResult.success) {
                    appState.user = { email: email, user_id: loginResult.user_id };
                    updateUI();
                    showList();
                    await loadUserItems();
                }
            }
        }, 2000);
    } else {
        errorDiv.textContent = result.message;
    }
}

async function login(event) {
    event.preventDefault();
    const email = document.getElementById('login-email').value;
    const password = document.getElementById('login-password').value;
    const errorDiv = document.getElementById('login-error');
    
    errorDiv.textContent = '';
    
    const result = await apiCall('login', { email, password }, 'POST');
    
    if (result.success) {
        appState.user = { email: email, user_id: result.user_id };
        updateUI();
        showList();
        await loadUserItems();
    } else {
        errorDiv.textContent = result.message;
    }
}

async function logout() {
    await apiCall('logout', null, 'POST');
    appState.user = null;
    appState.items = [];
    updateUI();
    showWelcome();
}

// Load user's items from server
async function loadUserItems() {
    const result = await apiCall('get_items');
    if (result.success) {
        appState.items = result.items;
        renderList();
        
        // Get share URL
        const shareResult = await apiCall('get_share_url');
        if (shareResult.success) {
            appState.shareUrl = shareResult.url;
        }
    }
}

// Navigation Functions
function showWelcome() {
    hideAllScreens();
    document.getElementById('welcome-screen').classList.remove('hidden');
}

function showRegister() {
    hideAllScreens();
    document.getElementById('register-form').classList.remove('hidden');
}

function showLogin() {
    hideAllScreens();
    document.getElementById('login-form').classList.remove('hidden');
}

function showList() {
    hideAllScreens();
    document.getElementById('list-interface').classList.remove('hidden');
    renderList();
}

async function showAccountSettings() {
    hideAllScreens();
    document.getElementById('account-settings').classList.remove('hidden');
    if (appState.user) {
        document.getElementById('account-email').value = appState.user.email;
    }
}

function hideAllScreens() {
    const screens = ['welcome-screen', 'register-form', 'login-form', 'list-interface', 'account-settings'];
    screens.forEach(screen => {
        document.getElementById(screen).classList.add('hidden');
    });
}

function updateUI() {
    const authBtn = document.getElementById('auth-btn');
    const accountBtn = document.getElementById('account-btn');
    const userEmail = document.getElementById('user-email');

    if (appState.user) {
        authBtn.textContent = 'Sign Out';
        authBtn.onclick = logout;
        accountBtn.classList.remove('hidden');
        userEmail.textContent = appState.user.email;
        userEmail.classList.remove('hidden');
    } else {
        authBtn.textContent = 'Sign In';
        authBtn.onclick = () => showLogin();
        accountBtn.classList.add('hidden');
        userEmail.classList.add('hidden');
    }
}

function toggleAuth() {
    if (appState.user) {
        logout();
    } else {
        showLogin();
    }
}

// List Functions
function renderList() {
    const container = document.getElementById('list-items');
    container.innerHTML = '';

    appState.items
        .sort((a, b) => a.position - b.position)
        .forEach(item => {
            const itemElement = createListItem(item);
            container.appendChild(itemElement);
        });
}

function createListItem(item) {
    const div = document.createElement('div');
    div.className = `list-item color-${item.color} ${item.done ? 'done' : ''}`;
    div.draggable = true;
    div.dataset.id = item.id;

    div.innerHTML = `
        <div class="drag-handle">⋮⋮</div>
        <div class="list-item-text" onclick="editItem(${item.id})">${item.text}</div>
        <div class="item-controls">
            <button class="control-btn done-btn ${item.done ? 'completed' : ''}" onclick="toggleDone(${item.id})">
                ${item.done ? '↶' : '✓'}
            </button>
            <button class="control-btn color-btn" onclick="showColorPicker(event, ${item.id})">🎨</button>
            <button class="control-btn delete-btn" onclick="showDeleteConfirm(${item.id})">×</button>
        </div>
    `;

    // Drag and drop events
    div.addEventListener('dragstart', (e) => {
        appState.draggedItem = item.id;
        div.classList.add('dragging');
    });

    div.addEventListener('dragend', (e) => {
        div.classList.remove('dragging');
        appState.draggedItem = null;
    });

    div.addEventListener('dragover', (e) => {
        e.preventDefault();
    });

    div.addEventListener('drop', (e) => {
        e.preventDefault();
        if (appState.draggedItem && appState.draggedItem !== item.id) {
            reorderItems(appState.draggedItem, item.id);
        }
    });

    return div;
}

async function addItem() {
    const input = document.getElementById('new-item-input');
    const text = input.value.trim();
    
    if (!text) return;

    const result = await apiCall('add_item', { text, color: 'blue' }, 'POST');
    
    if (result.success) {
        input.value = '';
        await loadUserItems(); // Reload to get updated positions
    } else {
        alert('Error adding item: ' + result.message);
    }
}

function handleEnter(event) {
    if (event.key === 'Enter') {
        addItem();
    }
}

async function editItem(id) {
    const textElement = document.querySelector(`[data-id="${id}"] .list-item-text`);
    const originalText = textElement.textContent;
    
    textElement.contentEditable = true;
    textElement.classList.add('editing');
    textElement.focus();

    function finishEdit() {
        textElement.contentEditable = false;
        textElement.classList.remove('editing');
        
        const newText = textElement.textContent.trim();
        if (newText && newText !== originalText) {
            updateItemText(id, newText);
        } else {
            textElement.textContent = originalText;
        }
    }

    textElement.addEventListener('blur', finishEdit, { once: true });
    textElement.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            finishEdit();
        }
    }, { once: true });
}

async function updateItemText(itemId, text) {
    const result = await apiCall('update_item', { item_id: itemId, text }, 'POST');
    if (!result.success) {
        alert('Error updating item: ' + result.message);
        await loadUserItems(); // Reload to reset state
    }
}

async function toggleDone(id) {
    const result = await apiCall('toggle_done', { item_id: id }, 'POST');
    
    if (result.success) {
        const item = appState.items.find(i => i.id === id);
        if (item) {
            item.done = result.done;
            renderList();
        }
    } else {
        alert('Error updating item: ' + result.message);
    }
}

function showColorPicker(event, id) {
    event.stopPropagation();
    appState.colorTarget = id;
    
    const picker = document.getElementById('color-picker');
    const button = event.target;
    const rect = button.getBoundingClientRect();
    
    picker.style.position = 'fixed';
    picker.style.top = rect.bottom + 10 + 'px';
    picker.style.left = rect.left + 'px';
    picker.classList.add('show');

    // Hide picker when clicking elsewhere
    setTimeout(() => {
        document.addEventListener('click', hideColorPicker, { once: true });
    }, 100);
}

function hideColorPicker() {
    document.getElementById('color-picker').classList.remove('show');
    appState.colorTarget = null;
}

async function changeColor(color) {
    if (appState.colorTarget) {
        const result = await apiCall('change_color', { 
            item_id: appState.colorTarget, 
            color: color 
        }, 'POST');
        
        if (result.success) {
            const item = appState.items.find(i => i.id === appState.colorTarget);
            if (item) {
                item.color = color;
                renderList();
            }
        } else {
            alert('Error changing color: ' + result.message);
        }
    }
    hideColorPicker();
}

function showDeleteConfirm(id) {
    appState.deleteTarget = id;
    document.getElementById('delete-confirm').classList.add('show');
}

function hideDeleteConfirm() {
    document.getElementById('delete-confirm').classList.remove('show');
    appState.deleteTarget = null;
}

async function confirmDelete() {
    if (appState.deleteTarget) {
        const result = await apiCall('delete_item', { item_id: appState.deleteTarget }, 'POST');
        
        if (result.success) {
            appState.items = appState.items.filter(i => i.id !== appState.deleteTarget);
            renderList();
        } else {
            alert('Error deleting item: ' + result.message);
        }
    }
    hideDeleteConfirm();
}

async function reorderItems(draggedId, targetId) {
    const draggedItem = appState.items.find(i => i.id === draggedId);
    const targetItem = appState.items.find(i => i.id === targetId);
    
    if (!draggedItem || !targetItem) return;

    // Optimistically update UI
    const draggedPosition = draggedItem.position;
    const targetPosition = targetItem.position;
    draggedItem.position = targetPosition;
    targetItem.position = draggedPosition;
    renderList();

    // Update on server
    const result = await apiCall('reorder_items', {
        item_id: draggedId,
        new_position: targetPosition
    }, 'POST');

    if (!result.success) {
        alert('Error reordering items: ' + result.message);
        await loadUserItems(); // Reload to fix state
    }
}

// Account Functions
async function updateEmail() {
    const newEmail = document.getElementById('account-email').value;
    
    if (!newEmail) {
        alert('Please enter an email address');
        return;
    }
    
    const result = await apiCall('update_email', { email: newEmail }, 'POST');
    
    if (result.success) {
        appState.user.email = newEmail;
        updateUI();
        alert('Email updated successfully!');
    } else {
        alert('Error updating email: ' + result.message);
    }
}

async function updatePassword() {
    const newPassword = document.getElementById('new-password').value;
    
    if (!newPassword) {
        alert('Please enter a password');
        return;
    }
    
    const result = await apiCall('update_password', { password: newPassword }, 'POST');
    
    if (result.success) {
        document.getElementById('new-password').value = '';
        alert('Password updated successfully!');
    } else {
        alert('Error updating password: ' + result.message);
    }
}

async function deleteAccount() {
    if (confirm('Are you sure you want to delete your account? This cannot be undone.')) {
        const result = await apiCall('delete_account', null, 'POST');
        
        if (result.success) {
            appState.user = null;
            appState.items = [];
            updateUI();
            showWelcome();
            alert('Account deleted successfully.');
        } else {
            alert('Error deleting account: ' + result.message);
        }
    }
}

// Share Functions
async function toggleShareLink() {
    const shareSection = document.getElementById('share-section');
    shareSection.classList.toggle('hidden');
    
    if (!shareSection.classList.contains('hidden') && appState.shareUrl) {
        document.getElementById('share-url').textContent = `${window.location.origin}/shared.php?list=${appState.shareUrl}`;
    }
}

function copyShareLink() {
    const shareUrl = document.getElementById('share-url').textContent;
    navigator.clipboard.writeText(shareUrl).then(() => {
        const original = document.getElementById('share-url').textContent;
        document.getElementById('share-url').textContent = 'Copied!';
        setTimeout(() => {
            document.getElementById('share-url').textContent = original;
        }, 1000);
    });
}

async function showForgotPassword() {
    const email = prompt('Enter your email address:');
    if (email) {
        const result = await apiCall('forgot_password', { email }, 'POST');
        if (result.success) {
            alert('Password reset instructions sent to your email.');
        } else {
            alert('Error: ' + result.message);
        }
    }
}

// Initialize the app when the page loads
document.addEventListener('DOMContentLoaded', initApp);

// Click outside to hide color picker
document.addEventListener('click', (e) => {
    if (!e.target.closest('#color-picker') && !e.target.closest('.color-btn')) {
        hideColorPicker();
    }
});
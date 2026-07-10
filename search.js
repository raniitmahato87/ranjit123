const searchBox = document.getElementById('searchBox');
const suggestions = document.getElementById('suggestions');
const resultsContainer = document.getElementById('results');

// Build a correct API base URL regardless of whether this page is /foodhub/search.html
// or /search.html (different relative paths).
function getApiBase() {
    const loc = window.location;

    // If we're already on /foodhub/* then /api/* is sibling of /foodhub/
    // Example: /FoodHubNepal/foodhub/search.html -> /FoodHubNepal/api/
    if (loc.pathname.includes('/foodhub/')) {
        return `${loc.origin}/${loc.pathname.split('/foodhub/')[0].replace(/\/$/, '')}/api/`;
    }

    // Fallback: assume /api/ is relative to current folder
    return new URL('../api/', loc.href).href;
}

const API_BASE = getApiBase();
let debounceTimer = null;

window.debouncedSearch = function() {

    if (!searchBox || !suggestions || !resultsContainer) return;

    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        const query = searchBox.value.trim();
        if (query.length < 2) {
            suggestions.innerHTML = '';
            resultsContainer.innerHTML = '<p>Please enter at least 2 characters to search.</p>';
            return;
        }
        performSearch(query);
    }, 250);
};

if (searchBox) {
    searchBox.addEventListener('input', window.debouncedSearch);
}

const searchForm = document.getElementById('searchForm');
if (searchForm) {
    searchForm.addEventListener('submit', function(event) {
        event.preventDefault();
        const query = searchBox.value.trim();
        if (query.length < 2) {
            resultsContainer.innerHTML = '<p>Please enter at least 2 characters to search.</p>';
            searchBox.focus();
            return;
        }
        const nextUrl = new URL(window.location.href);
        nextUrl.searchParams.set('q', query);
        window.history.replaceState({}, '', nextUrl);
        performSearch(query);
    });
}

async function performSearch(query) {
    if (!suggestions || !resultsContainer) return;

    suggestions.innerHTML = '';
    resultsContainer.innerHTML = '<p>Searching…</p>';

    try {
        const response = await fetch(`${API_BASE}search.php?q=${encodeURIComponent(query)}`);

        // Some environments may return non-JSON errors (HTML 404/500). Handle that safely.
        const contentType = response.headers.get('content-type') || '';
        if (!contentType.includes('application/json')) {
            resultsContainer.innerHTML = '<p>Search service error (invalid response). Please try again.</p>';
            return;
        }

        const data = await response.json();


        if (!response.ok || !data.ok) {
            resultsContainer.innerHTML = `<p>${data.error || 'Search failed. Please try again.'}</p>`;
            return;
        }

        if (!Array.isArray(data.data) || data.data.length === 0) {
            resultsContainer.innerHTML = '<p>No results found.</p>';
            return;
        }

        renderResults(data.data);
    } catch (error) {
        resultsContainer.innerHTML = '<p>Unable to search right now. Please try again later.</p>';
        console.error('Search error:', error);
    }
}

function renderResults(items) {
    suggestions.innerHTML = '';

    const restaurants = items.filter(item => item.result_type === 'restaurant');
    const foods = items.filter(item => item.result_type !== 'restaurant');
    const fragments = [];

    if (restaurants.length > 0) {
        fragments.push(`
            <div style="margin: 10px 0 18px;">
                <h2 style="margin: 0 0 10px; color: #198754; font-size: 20px;">
                    Restaurants
                </h2>
                <div class="group-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px;">
                    ${restaurants.map(item => `
                        <div class="result-item">
                            <h3>${escapeHtml(item.restaurant_name || '')}</h3>
                            ${item.description ? `<p>${escapeHtml(item.description)}</p>` : ''}
                            ${item.city ? `<p><strong>City:</strong> ${escapeHtml(item.city)}</p>` : ''}
                            <p><strong>Delivery:</strong> Rs ${escapeHtml(item.delivery_fee || 0)} / ${escapeHtml(item.delivery_time_min || '')}-${escapeHtml(item.delivery_time_max || '')} min</p>
                        </div>
                    `).join('')}
                </div>
            </div>
        `);
    }

    if (foods.length === 0) {
        resultsContainer.innerHTML = fragments.join('');
        return;
    }

    // Group foods by restaurant_name so the UI shows available menu items under their restaurant.
    const groups = new Map();

    for (const item of foods) {
        const restaurant = (item.restaurant_name && String(item.restaurant_name).trim())
            ? String(item.restaurant_name).trim()
            : 'Items';

        if (!groups.has(restaurant)) groups.set(restaurant, []);
        groups.get(restaurant).push(item);
    }

    // Render grouped restaurant headers + their matching foods.
    for (const [restaurant, groupItems] of groups.entries()) {
        fragments.push(`
            <div style="margin: 10px 0 18px;">
                ${restaurant !== 'Items' ? `
                    <h2 style="margin: 0 0 10px; color: #198754; font-size: 20px;">
                        ${escapeHtml(restaurant)}
                    </h2>
                ` : ''}

                <div class="group-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px;">
                    ${groupItems.map(item => {
                        const name = item.name ?? '';
                        const description = item.description || '';
                        const price = item.discount_price || item.price;
                        const category = item.category || '';

                        return `
                            <div class="result-item">
                                <h3>${escapeHtml(name)}</h3>
                                ${description ? `<p>${escapeHtml(description)}</p>` : ''}

                                ${price !== undefined && price !== null ? `<p><strong>Price:</strong> Rs ${escapeHtml(price)}</p>` : ''}
                                ${category ? `<p><strong>Category:</strong> ${escapeHtml(category)}</p>` : ''}
                            </div>
                        `;
                    }).join('')}
                </div>
            </div>
        `);
    }

    resultsContainer.innerHTML = fragments.join('');
}

function escapeHtml(text) {
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function initializeSearchPage() {
    if (!searchBox) return;

    const params = new URLSearchParams(window.location.search);
    const query = (params.get('q') || '').trim();

    if (query.length > 0) {
        searchBox.value = query;
    }

    if (query.length >= 2) {
        performSearch(query);
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeSearchPage);
} else {
    initializeSearchPage();
}

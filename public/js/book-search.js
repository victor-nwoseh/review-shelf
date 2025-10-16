// Wait for both DOM and form to be loaded
window.addEventListener('load', () => {
    // Debug: Log when script starts
    console.log('Book search script initialized');

    // Verify form fields exist
    const formFields = [
        'book_bookTitle',
        'book_author',
        'book_numberOfPages',
        'book_summary',
        'book_genre'
    ];

    // Debug: Log form field existence
    formFields.forEach(id => {
        const element = document.getElementById(id);
        console.log(`Form field ${id} exists:`, !!element);
    });

    const missingFields = formFields.filter(id => !document.getElementById(id));
    if (missingFields.length > 0) {
        console.error('Missing form fields:', missingFields);
        return;
    }

    // Debug: Log when event listeners are attached
    console.log('Attaching event listeners');

    document.querySelector('[data-modal-trigger="search-modal"]').addEventListener('click', () => {
        document.querySelector('.modal').style.display = 'block';
        document.querySelector('.modal-overlay').style.display = 'block';
        document.querySelector('.book-search-input').value = '';
        document.querySelector('.modal .search-results').innerHTML = '';
        document.querySelector('.modal .error-message').textContent = '';
    });

    document.querySelector('.close-modal').addEventListener('click', () => {
        closeModal();
    });

    document.querySelector('.modal-overlay').addEventListener('click', () => {
        closeModal();
    });

    function closeModal() {
        document.querySelector('.modal').style.display = 'none';
        document.querySelector('.modal-overlay').style.display = 'none';
        document.querySelector('.modal .error-message').textContent = '';
    }

    function showLoading() {
        const loadingDiv = document.createElement('div');
        loadingDiv.className = 'loading';
        loadingDiv.textContent = 'Loading...';
        document.querySelector('.modal .search-results').innerHTML = '';
        document.querySelector('.modal .search-results').appendChild(loadingDiv);
    }

    function showError(message) {
        const errorDiv = document.querySelector('.modal .error-message');
        errorDiv.textContent = message;
        errorDiv.style.display = 'block';
        setTimeout(() => {
            errorDiv.style.opacity = '0';
            setTimeout(() => {
                errorDiv.style.display = 'none';
                errorDiv.style.opacity = '1';
                errorDiv.textContent = '';
            }, 300);
        }, 3000);
    }

    let searchTimeout;
    const searchInput = document.querySelector('.book-search-input');
    if (!searchInput) {
        console.error('Search input not found');
        return;
    }

    searchInput.addEventListener('input', async (e) => {
        const query = e.target.value.trim();
        const resultsDiv = document.querySelector('.modal .search-results');
        const errorDiv = document.querySelector('.modal .error-message');
        
        clearTimeout(searchTimeout);
        errorDiv.textContent = '';
        
        if (!query) {
            resultsDiv.innerHTML = '';
            return;
        }

        showLoading();
        
        searchTimeout = setTimeout(async () => {
            try {
                const response = await fetch(`/api/books/search?q=${encodeURIComponent(query)}`);
                const data = await response.json();
                
                if (!response.ok) {
                    throw new Error(data.error || 'Failed to search books');
                }
                
                if (!Array.isArray(data)) {
                    throw new Error('Invalid response format');
                }
                
                resultsDiv.innerHTML = '';
                
                if (data.length === 0) {
                    resultsDiv.innerHTML = '<li class="no-results">No books found</li>';
                    return;
                }
                
                data.forEach(book => {
                    const li = document.createElement('li');
                    li.dataset.id = book.id;
                    li.innerHTML = `
                        <div class="book-item">
                            <img src="${book.thumbnail || '/images/no-cover.jpg'}" alt="${book.title}" onerror="this.src='/images/no-cover.jpg'">
                            <div class="book-info">
                                <h3>${book.title || 'Unknown Title'}</h3>
                                <p>by ${book.author || 'Unknown Author'}</p>
                                ${book.genre ? `<p class="genre">${book.genre}</p>` : ''}
                            </div>
                        </div>
                    `;
                    resultsDiv.appendChild(li);
                });
            } catch (error) {
                showError(error.message);
                resultsDiv.innerHTML = '';
            }
        }, 300);
    });

    const searchResults = document.querySelector('.modal .search-results');
    if (!searchResults) {
        console.error('Search results container not found');
        return;
    }

    searchResults.addEventListener('click', async (e) => {
        const li = e.target.closest('li');
        if (!li) return;
        
        showLoading();
        
        try {
            // Debug: Log the book ID being fetched
            console.log('Fetching book details for ID:', li.dataset.id);

            const response = await fetch(`/api/books/${li.dataset.id}/details`);
            const data = await response.json();
            
            // Debug: Log the API response
            console.log('API Response:', data);
            
            if (!response.ok) {
                throw new Error(data.error || 'Failed to fetch book details');
            }

            // Debug: Log the data we're about to use
            console.log('Book data to populate:', {
                title: data.title,
                author: data.author,
                pageCount: data.pageCount,
                description: data.description,
                genre: data.genre
            });

            // Verify all form fields exist before trying to populate
            const formFieldsData = {
                'book_bookTitle': data.title || '',
                'book_author': data.author || '',
                'book_numberOfPages': data.pageCount || '',
                'book_summary': data.description || '',
                'book_genre': data.genre || ''
            };

            // Debug: Log form field existence again before population
            Object.keys(formFieldsData).forEach(id => {
                const element = document.getElementById(id);
                console.log(`Form field ${id} exists before population:`, !!element);
            });

            // Try to populate each field and log any issues
            Object.entries(formFieldsData).forEach(([id, value]) => {
                const element = document.getElementById(id);
                if (!element) {
                    console.error(`Form field with ID "${id}" not found`);
                    return;
                }
                console.log(`Setting value for ${id}:`, value);
                element.value = value;
                element.classList.add('populated');
                setTimeout(() => element.classList.remove('populated'), 1000);
            });

            closeModal();
        } catch (error) {
            console.error('Error details:', error);
            showError(error.message);
        }
    });

    // Debug: Log when script is fully initialized
    console.log('Book search script fully initialized');
}); 
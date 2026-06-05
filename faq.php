<?php
/**
 * AKS Digital - FAQ Page
 */

require_once __DIR__ . '/config.php';

// Get FAQs grouped by category
$faqs = fetchAll("SELECT * FROM faq WHERE status = 'active' ORDER BY category, sort_order");

// Group by category
$grouped_faqs = [];
foreach ($faqs as $faq) {
    $grouped_faqs[$faq['category']][] = $faq;
}

$page_title = 'FAQ';
include __DIR__ . '/includes/header.php';
?>

<!-- Page Header -->
<section class="bg-primary text-white py-5">
    <div class="container">
        <div class="row justify-content-center text-center">
            <div class="col-lg-8">
                <h1 class="fw-bold mb-3">Frequently Asked Questions</h1>
                <p class="lead mb-0 opacity-75">Find answers to commonly asked questions</p>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <!-- Search -->
        <div class="row justify-content-center mb-5">
            <div class="col-lg-6">
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" id="faqSearch" class="form-control" placeholder="Search questions..." onkeyup="searchFAQ()">
                </div>
            </div>
        </div>
        
        <!-- FAQ Categories -->
        <?php foreach ($grouped_faqs as $category => $category_faqs): ?>
        <div class="mb-5 faq-category" data-category="<?php echo strtolower($category); ?>">
            <h3 class="fw-bold mb-4 text-capitalize"><?php echo $category; ?></h3>
            <div class="accordion" id="faq<?php echo ucfirst($category); ?>">
                <?php foreach ($category_faqs as $index => $faq): 
                    $faq_id = $category . '_' . $faq['id'];
                ?>
                <div class="accordion-item border-0 shadow-sm mb-3 faq-item" data-question="<?php echo strtolower($faq['question']); ?>">
                    <h2 class="accordion-header">
                        <button class="accordion-button <?php echo $index > 0 ? 'collapsed' : ''; ?>" 
                                type="button" 
                                data-mdb-collapse-init
                                data-mdb-target="#collapse<?php echo $faq_id; ?>">
                            <i class="fas fa-question-circle text-primary me-2"></i>
                            <?php echo $faq['question']; ?>
                        </button>
                    </h2>
                    <div id="collapse<?php echo $faq_id; ?>" 
                         class="accordion-collapse collapse <?php echo $index === 0 ? 'show' : ''; ?>" 
                         data-mdb-parent="#faq<?php echo ucfirst($category); ?>">
                        <div class="accordion-body">
                            <?php echo nl2br($faq['answer']); ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
        
        <!-- No Results Message -->
        <div id="noResults" class="text-center py-5 d-none">
            <i class="fas fa-search fa-3x text-muted mb-3"></i>
            <h5 class="text-muted">No questions found matching your search</h5>
            <p class="text-muted">Try different keywords or <a href="<?php echo BASE_URL; ?>/contact.php">contact support</a></p>
        </div>
        
        <!-- Still Need Help -->
        <div class="card border-0 shadow-sm mt-5">
            <div class="card-body text-center p-5">
                <h4 class="fw-bold mb-3">Still have questions?</h4>
                <p class="text-muted mb-4">Can't find the answer you're looking for? Please contact our support team.</p>
                <a href="<?php echo BASE_URL; ?>/contact.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-envelope me-2"></i>Contact Support
                </a>
            </div>
        </div>
    </div>
</section>

<script>
function searchFAQ() {
    const searchTerm = document.getElementById('faqSearch').value.toLowerCase();
    const faqItems = document.querySelectorAll('.faq-item');
    const categories = document.querySelectorAll('.faq-category');
    const noResults = document.getElementById('noResults');
    
    let visibleCount = 0;
    
    faqItems.forEach(item => {
        const question = item.getAttribute('data-question');
        if (question.includes(searchTerm)) {
            item.classList.remove('d-none');
            visibleCount++;
        } else {
            item.classList.add('d-none');
        }
    });
    
    // Show/hide categories based on visible items
    categories.forEach(category => {
        const visibleItems = category.querySelectorAll('.faq-item:not(.d-none)');
        if (visibleItems.length === 0 && searchTerm !== '') {
            category.classList.add('d-none');
        } else {
            category.classList.remove('d-none');
        }
    });
    
    // Show/hide no results message
    if (visibleCount === 0 && searchTerm !== '') {
        noResults.classList.remove('d-none');
    } else {
        noResults.classList.add('d-none');
    }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

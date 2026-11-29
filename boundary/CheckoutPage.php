<?php
/**
 * CheckoutPage (Boundary class)
 * Buying a paid course: apply a coupon, then confirm the payment.
 * DEMO MODE: no real money is taken - a real payment gateway would be connected here.
 */
require_once __DIR__ . '/Page.php';
require_once __DIR__ . '/../control/CourseManager.php';

class CheckoutPage
{
    public function handle(): void
    {
        $student = Page::requireStudent();
        $manager = new CourseManager();
        $course = $manager->getCourse((int) ($_GET['id'] ?? 0));
        if ($course === null || $course->isFree()) {
            Page::go('index.php?page=courses');
        }
        if ($manager->isEnrolled($student, $course->id)) {
            Page::go('index.php?page=course&id=' . $course->id);
        }
        $coupon = strtoupper(trim($_POST['coupon'] ?? ''));
        [$price, $discount, $couponError] = $manager->applyCoupon($course, $coupon);
        $errors = $couponError ? [$couponError] : [];

        if (Page::isPost() && isset($_POST['pay']) && !$errors) {
            $err = $manager->enroll($student, $course, $coupon, true);
            if ($err === '') {
                $first = $manager->getLessons($course->id)[0] ?? null;
                Page::go('index.php?page=lesson&id=' . ($first ? $first->id : 0), 'Payment completed. Welcome to "' . $course->title . '"!');
            }
            $errors[] = $err;
        }

        Page::header('Checkout', 'courses');
        echo '<section class="card form wide"><h1>Checkout</h1>';
        echo '<div class="alert info">Demo mode: this is a test payment. No real money is taken.</div>';
        Page::messages($errors, $discount ? "Coupon applied: $discount% off." : '');
        echo '<table class="summary"><tr><td>Course</td><td><b>' . Page::e($course->title) . '</b></td></tr>';
        echo '<tr><td>Price</td><td>' . Page::price($course->price) . '</td></tr>';
        if ($discount) {
            echo '<tr><td>Discount</td><td>-' . $discount . '%</td></tr>';
        }
        echo '<tr class="total"><td>Total</td><td>' . Page::price($price) . '</td></tr></table>';
        echo '<form method="post" class="inline" action="index.php?page=checkout&id=' . $course->id . '">' . Page::csrfField();
        echo '<input name="coupon" placeholder="Coupon code (try DEVPATH50)" value="' . Page::e($coupon) . '">';
        echo '<button class="btn small ghost" type="submit">Apply</button></form>';
        echo '<form method="post" action="index.php?page=checkout&id=' . $course->id . '">' . Page::csrfField();
        echo '<input type="hidden" name="coupon" value="' . Page::e($couponError ? '' : $coupon) . '">';
        echo '<button class="btn" type="submit" name="pay" value="1">' . ($price > 0 ? 'Confirm demo payment of ' . Page::price($price) : 'Enroll now') . '</button></form>';
        echo '<p class="muted center small"><a href="index.php?page=course&id=' . $course->id . '">Cancel</a></p></section>';
        Page::footer();
    }
}

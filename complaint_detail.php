<?php
// complaint_detail.php
require_once 'config/db.php';
require_once 'includes/helpers.php';
include 'includes/header.php';

$complaint_id = $_GET['id'] ?? null;

if (!$complaint_id) {
    echo "<div class='text-center p-10'>Complaint not found.</div>";
    include 'includes/footer.php';
    exit;
}

// Fetch complaint details
$stmt = $pdo->prepare("
    SELECT c.*, 
           u.full_name, u.profile_picture, u.role,
           (SELECT COUNT(*) FROM likes WHERE target_type = 'complaint' AND target_id = c.id) as like_count
    FROM complaints c
    LEFT JOIN users u ON c.user_id = u.id
    WHERE c.id = ?
");
$stmt->execute([$complaint_id]);
$complaint = $stmt->fetch();

if (!$complaint) {
    echo "<div class='text-center p-10'>Complaint not found.</div>";
    include 'includes/footer.php';
    exit;
}

// Privacy Check for Anonymous Complaints
$isLoggedIn = isset($_SESSION['user_id']);
$currentUserRole = $_SESSION['role'] ?? null;
$currentUserId = $_SESSION['user_id'] ?? null;

if ($complaint['is_anonymous']) {
    // Only allow if:
    // 1. User is an admin or moderator
    // 2. User is the author of the complaint
    $isAuthor = ($isLoggedIn && $currentUserId == $complaint['user_id']);
    $isAdmin = ($isLoggedIn && in_array($currentUserRole, ['admin', 'moderator']));

    if (!$isAuthor && !$isAdmin) {
        echo "<div class='max-w-4xl mx-auto px-6 py-20 text-center'>";
        echo "<div class='w-20 h-20 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto mb-6 shadow-sm border border-red-100'>";
        echo "<i class='fa-solid fa-lock text-3xl'></i>";
        echo "</div>";
        echo "<h2 class='font-heading font-black text-2xl text-slate-900 mb-2'>Private Complaint</h2>";
        echo "<p class='text-slate-500 max-w-sm mx-auto'>This grievance was submitted anonymously and is only visible to the author and university administration.</p>";
        echo "<a href='index.php' class='btn-primary inline-block mt-8 px-8 py-3 rounded-2xl text-white font-bold'>Return to Home</a>";
        echo "</div>";
        include 'includes/footer.php';
        exit;
    }
}

// Fetch comments
$stmt = $pdo->prepare("
    SELECT c.*, u.full_name, u.role
    FROM comments c
    JOIN users u ON c.user_id = u.id
    WHERE c.complaint_id = ?
    ORDER BY c.created_at ASC
");
$stmt->execute([$complaint_id]);
$comments = $stmt->fetchAll();

// Fetch solutions
$stmt = $pdo->prepare("
    SELECT s.*, u.full_name, u.role
    FROM solutions s
    JOIN users u ON s.posted_by = u.id
    WHERE s.complaint_id = ?
    ORDER BY s.upvotes_count DESC, s.created_at DESC
");
$stmt->execute([$complaint_id]);
$solutions = $stmt->fetchAll();

$authorName = $complaint['is_anonymous'] ? 'Anonymous Student' : htmlspecialchars($complaint['full_name']);
$initial = strtoupper(substr($authorName, 0, 1));

// Fetch existing appointment for this complaint
$stmt = $pdo->prepare("
    SELECT a.*, u.full_name as admin_name
    FROM appointments a
    LEFT JOIN users u ON a.admin_user_id = u.id
    WHERE a.complaint_id = ?
    LIMIT 1
");
$stmt->execute([$complaint_id]);
$appointment = $stmt->fetch();

?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="col-span-1 lg:col-span-2 space-y-6">
        
        <!-- Instagram Style Detail Card -->
        <div class="glass rounded-3xl overflow-hidden shadow-2xl border border-slate-200">
            <!-- Back button -->
            <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-4">
                <a href="index.php" class="text-slate-400 hover:text-indigo-600 transition-all w-10 h-10 flex items-center justify-center rounded-full hover:bg-indigo-50">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <h2 class="font-black text-slate-900 tracking-tight">Complaint Detail</h2>
            </div>

            <div class="p-8">
                <div class="flex items-center justify-between mb-8">
                    <div class="flex items-center gap-4">
                        <div class="w-16 h-16 rounded-full bg-gradient-to-br from-indigo-500 to-indigo-700 flex items-center justify-center text-white text-2xl font-bold shadow-lg ring-4 ring-white">
                            <?= $initial ?>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900 text-xl leading-tight"><?= $authorName ?></h3>
                            <p class="text-xs text-slate-400 font-bold uppercase tracking-widest"><?= date('F j, Y &middot; g:i a', strtotime($complaint['created_at'])) ?></p>
                        </div>
                    </div>
                    <div class="flex flex-col items-end gap-2">
                        <span class="text-[10px] font-black px-4 py-1.5 rounded-full border shadow-sm uppercase tracking-widest <?= getUrgencyColor($complaint['urgency_level']) ?>">
                            <?= htmlspecialchars($complaint['urgency_level']) ?>
                        </span>
                        <div class="flex items-center gap-2 px-3 py-1 bg-slate-100 rounded-full border border-slate-200">
                            <div class="w-2 h-2 rounded-full <?= $complaint['status'] === 'resolved' ? 'bg-green-500' : ($complaint['status'] === 'in_progress' ? 'bg-blue-500' : 'bg-yellow-500') ?>"></div>
                            <span class="text-[10px] font-bold text-slate-600 uppercase tracking-tighter"><?= str_replace('_', ' ', $complaint['status']) ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="bg-slate-50/50 rounded-3xl p-10 border border-slate-100 mb-8">
                    <p class="text-slate-800 text-2xl md:text-3xl font-medium leading-relaxed text-center">
                        "<?= nl2br(htmlspecialchars($complaint['complaint_text'])) ?>"
                    </p>
                </div>

                <?php if ($complaint['category']): ?>
                    <div class="mb-8 flex justify-center">
                        <span class="inline-flex items-center gap-2 text-xs font-black text-indigo-600 bg-indigo-50 px-5 py-2.5 rounded-2xl border border-indigo-100">
                            <i class="fa-solid fa-hashtag"></i> <?= strtoupper(htmlspecialchars($complaint['category'])) ?>
                        </span>
                    </div>
                <?php endif; ?>
                
                <!-- Social Stats -->
                <div class="flex items-center gap-8 pt-6 border-t border-slate-100">
                    <button onclick="toggleLike('complaint', <?= $complaint['id'] ?>, this)" class="flex items-center gap-2 group" title="I am facing this issue too">
                        <?php $isLikedDetail = ($complaint['like_count'] > 0); /* Basic check, actual user like status should ideally be checked */ ?>
                        <i class="<?= $isLikedDetail ? 'fa-solid text-amber-500 text-2xl animate-hand' : 'fa-regular text-slate-400 text-2xl group-hover:text-amber-500' ?> fa-hand transition-all"></i>
                        <span class="text-sm font-black text-slate-700"><?= $complaint['like_count'] ?></span>
                    </button>
                    <div class="flex items-center gap-2">
                        <i class="fa-regular fa-comment text-2xl text-slate-400"></i>
                        <span class="text-sm font-black text-slate-700"><?= count($comments) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Comment / Solution form -->
        <?php if ($isLoggedIn): ?>
            <?php 
                $isAdmin = in_array($_SESSION['role'], ['admin', 'moderator']); 
            ?>
            <div class="glass rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
                <?php if ($isAdmin): ?>
                    <!-- Admin View: Only Solution -->
                    <div class="flex border-b border-slate-100">
                        <div class="flex-1 py-4 font-black text-[10px] uppercase tracking-widest text-green-600 border-b-2 border-green-600 text-center">
                            Resolve Complaint (Official Solution)
                        </div>
                    </div>
                    <div class="p-6">
                        <form id="form-solution" action="actions/solution.php" method="POST" class="block">
                            <input type="hidden" name="complaint_id" value="<?= $complaint['id'] ?>">
                            <div class="flex gap-4">
                                <div class="w-10 h-10 rounded-full bg-green-600 flex items-center justify-center text-white font-bold flex-shrink-0 shadow-sm">
                                    <?= strtoupper(substr($_SESSION['full_name'], 0, 1)) ?>
                                </div>
                                <div class="flex-1 space-y-4">
                                    <div class="relative">
                                        <input type="text" name="title" class="w-full bg-slate-50 border-slate-200 rounded-xl focus:ring-green-500 focus:border-green-500 px-4 py-3 text-sm font-bold" placeholder="Solution Title (e.g., Action Taken)" required>
                                    </div>
                                    <textarea name="content" rows="3" class="w-full bg-slate-50 border-slate-200 rounded-2xl focus:ring-green-500 focus:border-green-500 resize-none px-4 py-3 text-sm" placeholder="Describe the official resolution or action taken..." required></textarea>
                                    <div class="flex justify-end">
                                        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-black py-2.5 px-8 rounded-xl transition-all text-[10px] uppercase tracking-widest shadow-lg shadow-green-100">
                                            Resolve Complaint
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <!-- Student View: Only Comment -->
                    <div class="flex border-b border-slate-100">
                        <div class="flex-1 py-4 font-black text-[10px] uppercase tracking-widest text-indigo-600 border-b-2 border-indigo-600 text-center">
                            Add Comment
                        </div>
                    </div>
                    <div class="p-6">
                        <form id="form-comment" onsubmit="submitComment(event, this)" class="block">
                            <input type="hidden" name="complaint_id" value="<?= $complaint['id'] ?>">
                            <div class="flex gap-4">
                                <div class="w-10 h-10 rounded-full bg-indigo-600 flex items-center justify-center text-white font-bold flex-shrink-0 shadow-sm">
                                    <?= strtoupper(substr($_SESSION['full_name'], 0, 1)) ?>
                                </div>
                                <div class="flex-1">
                                    <textarea name="content" rows="2" class="w-full bg-slate-50 border-slate-200 rounded-2xl focus:ring-indigo-500 focus:border-indigo-500 resize-none px-4 py-3 text-sm" placeholder="Write a comment..." required></textarea>
                                    <div class="flex justify-end mt-3">
                                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-black py-2 px-6 rounded-xl transition-all text-[10px] uppercase tracking-widest shadow-lg shadow-indigo-100">Post Comment</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <!-- Solutions Section -->
        <?php if (count($solutions) > 0): ?>
            <div class="mt-12">
                <h3 class="text-xs font-black text-slate-400 uppercase tracking-[0.2em] mb-6 flex items-center gap-3">
                    <span class="w-8 h-px bg-slate-200"></span> Official Resolution <span class="flex-1 h-px bg-slate-200"></span>
                </h3>
                <div class="space-y-6">
                    <?php foreach ($solutions as $sol): ?>
                        <div class="glass rounded-3xl border-2 border-green-500/30 p-8 relative overflow-hidden bg-green-50/10">
                            <div class="absolute top-0 right-0 px-6 py-2 bg-green-500 text-white text-[10px] font-black uppercase tracking-widest rounded-bl-2xl">
                                <i class="fa-solid fa-check-double mr-1"></i> Solution Provided
                            </div>
                            
                            <div class="flex items-center gap-3 mb-6">
                                <div class="w-10 h-10 rounded-full bg-green-600 flex items-center justify-center text-white font-bold shadow-lg">
                                    <?= strtoupper(substr($sol['full_name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <h4 class="font-bold text-slate-900 leading-tight"><?= htmlspecialchars($sol['full_name']) ?></h4>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest"><?= time_elapsed_string($sol['created_at']) ?> &middot; ADMINISTRATION</p>
                                </div>
                            </div>

                            <h4 class="font-black text-slate-800 text-lg mb-3"><?= htmlspecialchars($sol['title']) ?></h4>
                            <p class="text-slate-700 leading-relaxed mb-6 bg-white/50 p-4 rounded-2xl border border-green-100/50 italic">
                                <?= nl2br(htmlspecialchars($sol['content'])) ?>
                            </p>
                            
                            <div class="flex items-center gap-4">
                                <form action="actions/vote.php" method="POST" class="flex items-center gap-1 bg-white rounded-full px-3 py-1 border border-slate-200 shadow-sm">
                                    <input type="hidden" name="solution_id" value="<?= $sol['id'] ?>">
                                    <button type="submit" name="vote" value="up" class="w-8 h-8 flex items-center justify-center text-slate-400 hover:text-green-600 transition-colors">
                                        <i class="fa-solid fa-arrow-up"></i>
                                    </button>
                                    <span class="font-black text-xs px-2"><?= $sol['upvotes_count'] ?></span>
                                    <div class="w-px h-4 bg-slate-200 mx-1"></div>
                                    <button type="submit" name="vote" value="down" class="w-8 h-8 flex items-center justify-center text-slate-400 hover:text-red-600 transition-colors">
                                        <i class="fa-solid fa-arrow-down"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Comments Section -->
        <div class="mt-12">
            <h3 class="text-xl font-black text-slate-900 mb-6 flex items-center gap-3">
                <i class="fa-regular fa-comments text-indigo-600"></i> Peer Feedback
            </h3>
            
            <?php if (count($comments) > 0): ?>
                <div class="space-y-4">
                    <?php foreach ($comments as $comment): ?>
                        <div class="glass rounded-3xl border border-slate-100 p-6 flex gap-4 transition-all hover:shadow-lg">
                            <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center text-indigo-600 font-bold flex-shrink-0 shadow-sm border border-white">
                                <?= strtoupper(substr($comment['full_name'], 0, 1)) ?>
                            </div>
                            <div class="flex-1">
                                <div class="flex items-center justify-between mb-2">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-slate-900 text-sm"><?= htmlspecialchars($comment['full_name']) ?></span>
                                        <?php if($comment['role'] == 'admin' || $comment['role'] == 'moderator'): ?>
                                            <span class="text-[9px] bg-indigo-600 text-white px-2 py-0.5 rounded-full font-black uppercase tracking-widest"><?= $comment['role'] ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="text-[10px] text-slate-400 font-bold uppercase tracking-widest"><?= time_elapsed_string($comment['created_at']) ?></span>
                                </div>
                                <p class="text-slate-600 text-sm leading-relaxed"><?= nl2br(htmlspecialchars($comment['content'])) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="p-12 text-center bg-slate-50/50 rounded-3xl border border-dashed border-slate-200">
                    <p class="text-slate-400 font-bold text-sm">No feedback yet. Be the first to share your thoughts!</p>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- Right Sidebar (Appointments) -->
    <div class="col-span-1 hidden lg:block">
        <div class="glass rounded-3xl shadow-xl border border-slate-200 p-8 sticky top-24">
            <h3 class="font-black text-slate-900 text-lg mb-6 flex items-center gap-3 uppercase tracking-tighter">
                <i class="fa-regular fa-calendar-check text-indigo-600 text-xl"></i> Appointment
            </h3>
            
            <?php 
            $canSeeAppointment = false;
            if ($appointment) {
                $isAppointmentOwner = ($isLoggedIn && $_SESSION['user_id'] == $appointment['user_id']);
                $isAdmin = ($isLoggedIn && in_array($_SESSION['role'], ['admin', 'moderator']));
                if ($isAppointmentOwner || $isAdmin) {
                    $canSeeAppointment = true;
                }
            }
            ?>

            <?php if ($canSeeAppointment): ?>
                <!-- Appointment exists -->
                <div class="space-y-6">
                    <div class="p-6 bg-indigo-600 rounded-3xl text-white shadow-xl shadow-indigo-100 relative overflow-hidden">
                        <div class="absolute -top-4 -right-4 w-16 h-16 bg-white/10 rounded-full blur-xl"></div>
                        <div class="text-[10px] font-black uppercase tracking-[0.2em] opacity-60 mb-4">Scheduled Session</div>
                        
                        <div class="space-y-3 relative z-10">
                            <div class="flex items-center gap-3 font-bold text-lg">
                                <i class="fa-solid fa-clock opacity-60"></i>
                                <?= date('M j, g:i a', strtotime($appointment['appointment_date'])) ?>
                            </div>
                            <div class="flex items-center gap-3 text-sm opacity-90 font-medium">
                                <i class="fa-solid fa-location-dot opacity-60"></i>
                                <?= ucfirst(str_replace('_', ' ', $appointment['meeting_type'])) ?>
                            </div>
                        </div>

                        <?php if ($appointment['admin_name']): ?>
                            <div class="mt-6 pt-6 border-t border-white/10 text-xs flex items-center gap-3">
                                <div class="w-6 h-6 rounded-full bg-white/20 flex items-center justify-center font-bold"><?= strtoupper(substr($appointment['admin_name'], 0, 1)) ?></div>
                                <span class="opacity-80">Moderator: <span class="font-black"><?= htmlspecialchars($appointment['admin_name']) ?></span></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="text-center">
                        <span class="inline-block px-6 py-2 rounded-full text-[10px] font-black uppercase tracking-widest border-2
                            <?= $appointment['status'] == 'confirmed' ? 'border-green-500 text-green-600' : 'border-amber-400 text-amber-500' ?>">
                            <i class="fa-solid <?= $appointment['status'] == 'confirmed' ? 'fa-check' : 'fa-hourglass' ?> mr-1"></i>
                            <?= strtoupper($appointment['status']) ?>
                        </span>
                    </div>
                </div>

            <?php elseif ($isLoggedIn && ($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'moderator')): ?>
                <!-- Admin can set appointment -->
                <p class="text-xs text-slate-500 font-medium leading-relaxed mb-6">Schedule a formal session with the student to resolve this grievance officially.</p>
                <form action="actions/appointment.php" method="POST" class="space-y-4">
                    <input type="hidden" name="complaint_id" value="<?= $complaint['id'] ?>">
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Select Date & Time</label>
                        <input type="datetime-local" name="appointment_date" required class="w-full bg-slate-50 border-slate-200 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 px-4 py-3 text-sm font-bold">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Meeting Protocol</label>
                        <select name="meeting_type" class="w-full bg-slate-50 border-slate-200 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 px-4 py-3 text-sm font-bold appearance-none">
                            <option value="in_person">Physical Meeting (Office)</option>
                            <option value="online">Virtual Session (Google Meet)</option>
                            <option value="phone">Priority Phone Call</option>
                        </select>
                    </div>
                    <button type="submit" class="w-full btn-orange py-3.5 shadow-lg shadow-orange-100">
                        Confirm Appointment
                    </button>
                </form>

            <?php elseif ($isLoggedIn && $complaint['user_id'] == $_SESSION['user_id']): ?>
                <!-- Student waiting for appointment -->
                <div class="text-center py-10 bg-indigo-50/50 rounded-3xl border border-dashed border-indigo-200">
                    <div class="w-16 h-16 bg-white rounded-2xl flex items-center justify-center mx-auto mb-6 text-indigo-600 shadow-xl shadow-indigo-100 rotate-3">
                        <i class="fa-solid fa-hourglass-half text-2xl animate-pulse"></i>
                    </div>
                    <h4 class="font-black text-slate-900 text-sm mb-2">Pending Moderator Review</h4>
                    <p class="text-xs text-slate-500 leading-relaxed px-4">Our administration is reviewing your grievance. A formal appointment will appear here if required.</p>
                </div>

            <?php elseif (!$isLoggedIn): ?>
                <div class="text-center">
                    <a href="javascript:void(0)" onclick="openAuthModal('login')" class="btn-orange w-full py-3">Sign in to book</a>
                </div>
            <?php else: ?>
                <div class="p-6 text-center bg-slate-50 rounded-2xl border border-slate-100">
                    <i class="fa-solid fa-lock text-slate-300 mb-3 text-xl"></i>
                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">Appointment Restricted</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>



<?php include 'includes/footer.php'; ?>

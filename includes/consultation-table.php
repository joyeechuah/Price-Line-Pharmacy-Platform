<?php
// Consultation requests table, shared by the admin and pharmacist pages.
// The page sets $requests, $status ('all', 'pending' or 'contacted'), $statusCounts and $canDelete.
?>
        <form action="consultation.php" method="GET" class="filter-bar" data-auto-submit>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="all"<?php if ($status === 'all') echo ' selected'; ?>>All requests (<?php echo $statusCounts['pending'] + $statusCounts['contacted']; ?>)</option>
                    <option value="pending"<?php if ($status === 'pending') echo ' selected'; ?>>Pending (<?php echo $statusCounts['pending']; ?>)</option>
                    <option value="contacted"<?php if ($status === 'contacted') echo ' selected'; ?>>Contacted (<?php echo $statusCounts['contacted']; ?>)</option>
                </select>
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-secondary">Apply</button>
            </div>
        </form>

        <?php if (empty($requests)): ?>
            <div class="empty-state">
                <h3><?php echo $status === 'all' ? 'No consultation requests yet' : 'No ' . $status . ' requests'; ?></h3>
                <p>Requests sent by customers appear here.</p>
            </div>
        <?php else: ?>
            <p class="result-count" role="status">Showing <?php echo count($requests); ?> <?php echo count($requests) === 1 ? 'request' : 'requests'; ?>. Times are Malaysia time.</p>
            <div class="table-wrap">
                <table class="table">
                    <caption class="visually-hidden">Consultation requests</caption>
                    <thead>
                        <tr>
                            <th scope="col">Request</th>
                            <th scope="col">Question</th>
                            <th scope="col">Preferred time</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $request): ?>
                            <?php
                            $requestId = (int) $request['consultation_id'];
                            $question = $request['question'];
                            $isLong = mb_strlen($question) > 140;
                            ?>
                            <tr>
                                <td>
                                    <span class="cell-title">#<?php echo $requestId; ?> <?php echo htmlspecialchars($request['customer_name']); ?></span>
                                    <span class="cell-sub"><?php echo htmlspecialchars($request['contact_number']); ?></span>
                                    <?php if (!empty($request['customer_email'])): ?>
                                        <span class="cell-sub"><?php echo htmlspecialchars($request['customer_email']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="cell-question">
                                    <?php if ($isLong): ?>
                                        <details>
                                            <summary><?php echo htmlspecialchars(mb_substr($question, 0, 140)); ?>&hellip; <span class="read-more">Read all</span></summary>
                                            <p><?php echo nl2br(htmlspecialchars($question)); ?></p>
                                        </details>
                                    <?php else: ?>
                                        <?php echo nl2br(htmlspecialchars($question)); ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo formatDate($request['preferred_datetime'], true); ?>
                                    <span class="cell-sub">Sent <?php echo formatDate($request['created_at']); ?></span>
                                </td>
                                <td><?php echo statusBadge($request['status']); ?></td>
                                <td class="actions">
                                    <form action="consultation.php?status=<?php echo $status; ?>" method="POST">
                                        <input type="hidden" name="consultation_id" value="<?php echo $requestId; ?>">
                                        <?php if ($request['status'] === 'pending'): ?>
                                            <button type="submit" name="action" value="contacted" class="btn btn-secondary btn-sm">Mark contacted<span class="visually-hidden"> for request #<?php echo $requestId; ?></span></button>
                                        <?php endif; ?>
                                        <?php if ($canDelete): ?>
                                            <button type="submit" name="action" value="delete" class="btn-link is-danger"
                                                    data-confirm="Delete consultation request #<?php echo $requestId; ?> from <?php echo htmlspecialchars($request['customer_name']); ?>? This cannot be undone."
                                                    data-confirm-action="Delete request">Delete<span class="visually-hidden"> request #<?php echo $requestId; ?></span></button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

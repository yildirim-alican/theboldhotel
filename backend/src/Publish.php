<?php
declare(strict_types=1);
namespace TBH;

/** "Yayınla": GitHub Actions'ı repository_dispatch ile tetikler; CI içerikleri /api/export'tan çeker. */
final class Publish
{
    public static function trigger(string $target): array
    {
        $target = $target === 'production' ? 'production' : 'staging';
        q('INSERT INTO tbh_build_jobs (target, status, triggered_by) VALUES (?, "queued", ?)', [$target, $_SESSION['uid'] ?? null]);
        $jobId = (int)db()->lastInsertId();
        $repo = env('GITHUB_REPO'); $token = env('GITHUB_DISPATCH_TOKEN');
        if (!$repo || !$token) {
            q('UPDATE tbh_build_jobs SET status = "failed", message = ? WHERE id = ?', ['Yayın bağlantısı hazır değil.', $jobId]);
            return ['ok' => false, 'job' => $jobId, 'message' => 'Yayın bağlantısı henüz hazır değil. Teknik destek ekibine iletin.'];
        }
        $ch = curl_init("https://api.github.com/repos/$repo/dispatches");
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => ["Authorization: Bearer $token", 'Accept: application/vnd.github+json', 'User-Agent: tbh-panel', 'X-GitHub-Api-Version: 2022-11-28'],
            CURLOPT_POSTFIELDS => json_encode(['event_type' => "publish-$target", 'client_payload' => ['job_id' => $jobId, 'target' => $target]]),
        ]);
        curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $ok = $code === 204;
        q('UPDATE tbh_build_jobs SET status = ?, message = ? WHERE id = ?', [$ok ? 'running' : 'failed', $ok ? 'Yayın başlatıldı' : 'Yayın başlatılamadı', $jobId]);
        audit('publish', 'build', (string)$jobId, null, ['target' => $target, 'http' => $code]);
        return ['ok' => $ok, 'job' => $jobId, 'message' => $ok ? 'Yayın başlatıldı. Birkaç dakika içinde sitede görünür.' : 'Yayın başlatılamadı. Teknik destek ekibine iletin.'];
    }
}

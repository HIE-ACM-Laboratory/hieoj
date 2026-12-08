<?php
include("template/$OJ_TEMPLATE/header.php");
$specs = (array)$specs;
$viz_has_data = false;
foreach ($specs as $viz_spec) {
    if (!empty($viz_spec['has_data'])) { $viz_has_data = true; break; }
}
?>
<style>
.viz-pick { max-width: 860px; margin: 32px auto 60px; padding: 0 16px; }
.viz-pick h1 { font-size: 26px; margin: 0 0 6px; }
.viz-pick .viz-pick-sub { color: #596a82; font-size: 14px; margin: 0 0 22px; }
.viz-pick .viz-pick-domain { display: inline-block; font-size: 12px; color: #245dd8; background: #eef3ff; border-radius: 999px; padding: 3px 10px; margin-bottom: 10px; }
.viz-pick-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 12px; }
.viz-pick-item { display: flex; align-items: center; gap: 16px; background: #fff; border: 1px solid #dce3ec; border-radius: 12px; padding: 16px 18px; }
.viz-pick-text { flex: 1; min-width: 0; }
.viz-pick-text b { display: block; font-size: 16px; margin-bottom: 4px; }
.viz-pick-text span { color: #596a82; font-size: 13px; }
.viz-pick-btn { flex: 0 0 auto; display: inline-flex; align-items: center; gap: 6px; padding: 9px 18px; border-radius: 8px; background: #245dd8; color: #fff; font-size: 14px; font-weight: 600; text-decoration: none; }
.viz-pick-btn:hover { background: #1d4db8; color: #fff; }
.viz-pick-btn.is-external { background: #fff; color: #245dd8; border: 1px solid #245dd8; }
.viz-pick-btn.is-external:hover { background: #eef3ff; color: #1d4db8; }
.viz-pick-back { display: inline-block; margin-top: 22px; color: #596a82; font-size: 14px; }
.viz-pick-back:hover { color: #245dd8; }
.viz-pick-empty { background: #fff; border: 1px dashed #dce3ec; border-radius: 12px; padding: 28px; text-align: center; color: #596a82; }
@media (max-width: 640px) {
  .viz-pick-item { flex-direction: column; align-items: flex-start; }
  .viz-pick-btn { width: 100%; justify-content: center; }
}
</style>

<div class="viz-pick">
<?php if (!$node) { ?>
  <h1>没有找到这个知识点</h1>
  <p class="viz-pick-sub">知识点可能已被停用，或者链接不完整。</p>
  <a class="viz-pick-back" href="knowledge_graph.php">← 去知识地图看看</a>
<?php } else { ?>
  <div class="viz-pick-domain"><?php echo htmlspecialchars((string)$node['domain'], ENT_QUOTES, 'UTF-8'); ?></div>
  <h1><?php echo htmlspecialchars((string)$node['name'], ENT_QUOTES, 'UTF-8'); ?></h1>
  <p class="viz-pick-sub">
    <?php echo htmlspecialchars((string)$node['description'], ENT_QUOTES, 'UTF-8'); ?>
  </p>

  <?php if (!count($specs)) { ?>
    <div class="viz-pick-empty">这个知识点暂时还没有配套动画。</div>
  <?php } else { ?>
    <?php if ($problem && $viz_has_data) { ?>
      <p class="viz-pick-sub">已带入第 <?php echo intval($problem['problem_id']); ?> 题的样例数据，动画里的初始状态就是这道题的输入。</p>
    <?php } ?>
    <ul class="viz-pick-list">
      <?php foreach ($specs as $spec) { ?>
        <li class="viz-pick-item">
          <div class="viz-pick-text">
            <b><?php echo htmlspecialchars($spec['title'], ENT_QUOTES, 'UTF-8'); ?></b>
            <span><?php echo htmlspecialchars($spec['desc'], ENT_QUOTES, 'UTF-8'); ?></span>
          </div>
          <a class="viz-pick-btn<?php echo $spec['kind'] === 'external' ? ' is-external' : ''; ?>"
             href="<?php echo htmlspecialchars($spec['url'], ENT_QUOTES, 'UTF-8'); ?>"
             <?php if ($spec['kind'] === 'external') echo 'target="_blank" rel="noopener noreferrer"'; ?>>
            <?php echo $spec['kind'] === 'external' ? '去 VisuAlgo' : '开始动画'; ?>
          </a>
        </li>
      <?php } ?>
    </ul>
  <?php } ?>

  <?php if ($problem) { ?>
    <a class="viz-pick-back" href="problem.php?id=<?php echo intval($problem['problem_id']); ?>">← 返回题目 <?php echo intval($problem['problem_id']); ?></a>
  <?php } else { ?>
    <a class="viz-pick-back" href="knowledge_graph.php">← 返回知识地图</a>
  <?php } ?>
<?php } ?>
</div>

<?php include("template/$OJ_TEMPLATE/footer.php"); ?>

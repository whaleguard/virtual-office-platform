<?php
/** 공간 등록 입력칸 (가입 화면 · 내 공간 추가에서 같이 씀) */
function owner_space_fields(): string
{
    ob_start(); ?>
    <div class="row2">
      <div class="field"><label for="rg">지역</label><select id="rg" class="inp" name="region" required><option value="">선택</option><?php foreach (regions() as $r): ?><option <?= input('region') === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="sn">공간 이름 (선택)</label><input id="sn" class="inp" name="space_name" placeholder="예: 부산 초량점 · 비우면 주소로 정해요" value="<?= e(input('space_name')) ?>"></div>
    </div>
    <div class="field"><label for="ad">건물 주소</label><input id="ad" class="inp" name="address" placeholder="도로명 주소" value="<?= e(input('address')) ?>" required></div>
    <div class="row2">
      <div class="field"><label for="dt">상세 주소</label><input id="dt" class="inp" name="address_detail" placeholder="예: 3층 302호" value="<?= e(input('address_detail')) ?>"></div>
      <div class="field"><label for="cp">받을 수 있는 업체 수 (대략)</label><input id="cp" class="inp" type="number" min="0" name="capacity" value="<?= e(input('capacity')) ?>"></div>
    </div>
    <label class="chk"><input type="checkbox" name="has_meeting_room" value="1" <?= input('has_meeting_room') ? 'checked' : '' ?>> 고객이 쓸 수 있는 회의실이 있어요</label>
    <div class="row2">
      <div class="field"><label for="of">건물 소유 확인 서류 (등기부등본 등, 선택)</label><input id="of" class="inp" type="file" name="ownership_file" accept=".pdf,image/*"></div>
      <div class="field"><label for="im">공간 사진 (선택)</label><input id="im" class="inp" type="file" name="image" accept="image/*"></div>
    </div>
    <div class="field"><label for="ds">공간 소개 (선택)</label><textarea id="ds" class="inp" name="description" placeholder="예: 초량역 1번 출구 3분. 평일 9시~6시 관리인 상주."><?= e(input('description')) ?></textarea></div>
    <?php return (string) ob_get_clean();
}

/** 입력값 → landlord_add_space 배열. 오류면 문자열 반환 */
function owner_space_input()
{
    if (!in_array(input('region'), regions(), true) || trim((string) input('address')) === '') return '공간의 지역과 주소를 입력해 주세요.';
    return [
        'region' => input('region'), 'name' => trim((string) input('space_name')), 'address' => trim((string) input('address')), 'address_detail' => trim((string) input('address_detail')),
        'capacity' => (int) input('capacity'), 'has_meeting_room' => (bool) input('has_meeting_room'), 'description' => trim((string) input('description')),
        'ownership_file' => save_upload($_FILES['ownership_file'] ?? [], 'landlord'), 'image' => save_upload($_FILES['image'] ?? [], 'branch', ['jpg', 'jpeg', 'png', 'webp']),
    ];
}

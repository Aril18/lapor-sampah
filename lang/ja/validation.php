<?php

return [
    'required' => ':attributeを入力してください。',
    'string' => ':attributeは文字列で入力してください。',
    'email' => '有効なメールアドレスを入力してください。',
    'boolean' => ':attributeは真または偽を指定してください。',
    'integer' => ':attributeは整数で入力してください。',
    'numeric' => ':attributeは数値で入力してください。',
    'image' => ':attributeには画像を指定してください。',
    'mimes' => ':attributeは次の形式で指定してください：:values。',
    'uploaded' => ':attributeをアップロードできませんでした。ファイルサイズを確認して再試行してください。',
    'current_password' => '現在のパスワードが違います。',
    'unique' => ':attributeはすでに使用されています。',
    'in' => ':attributeの選択が正しくありません。',
    'confirmed' => ':attributeの確認が一致しません。',
    'required_with' => ':valuesを入力する場合は:attributeも入力してください。',
    'min' => [
        'string' => ':attributeは:min文字以上で入力してください。',
        'numeric' => ':attributeは:min以上で入力してください。',
        'file' => ':attributeは:minキロバイト以上で指定してください。',
        'array' => ':attributeは:min個以上指定してください。',
    ],
    'max' => [
        'string' => ':attributeは:max文字以内で入力してください。',
        'file' => ':attributeは:maxキロバイト以内で指定してください。',
        'numeric' => ':attributeは:max以下で入力してください。',
        'array' => ':attributeは:max個以内で指定してください。',
    ],
    'between' => [
        'numeric' => ':attributeは:minから:maxの間で入力してください。',
        'string' => ':attributeは:min文字から:max文字で入力してください。',
    ],
    'attributes' => [
        'locale' => '言語', 'page' => 'ページ', 'q' => '検索キーワード',
        'sort' => '並び順', 'status' => '状況', 'remove_avatar' => '写真の削除',
        'email' => 'メールアドレス', 'password' => 'パスワード',
    ],
];

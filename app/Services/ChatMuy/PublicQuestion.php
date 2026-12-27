<?php
declare(strict_types=1);
namespace App\Services\ChatMuy;

/** Conservative pre-API allowlist for non-sensitive aggregate questions.
 * Unknown words are rejected locally rather than sent to an external provider.
 */
final class PublicQuestion
{
    public static function allowed(string $question):bool
    {
        $q=mb_strtolower(trim($question),'UTF-8');
        if($q===''||mb_strlen($q)>500||preg_match('/[@#:\\/\\\\_]|[0-9]{5,}/u',$q))return false;
        // Punctuation, letters, Devanagari vowel signs and approved periods only.
        if(preg_match('/[^a-z0-9\x{0900}-\x{097F}\s.,?!;\-]/u',$q))return false;
        $vocab=explode(' ', 'hi hello hey namaste please show me give tell count total how many what is are was were number numbers of in for from to till date month year years today yesterday this last current all time state uttarakhand district districts wise by breakup breakdown top bottom highest lowest best worst which and or compare comparison now then there only same again previous more less than much data report reports progress cfa application applications registration registrations form forms submitted onboarding onboard onboarded incubatee incubatees service services case cases approval approvals pending approved rejected sent back draft status active staff bpde coordinator coordinators working market linkage linkages online offline mode fssai udyam utdb gst artisan trademark gi seller mentorship almora bageshwar chamoli champawat dehradun haridwar nainital pauri garhwal pithoragarh rudraprayag tehri udham singh nagar uttarkashi january february march april may june july august september october november december jan feb mar apr jun jul aug sep sept oct nov dec financial fiscal fy q1 q2 q3 q4 quarter quarters period kitne kitna kitni batao dikhao bata bta dikha count ka ki ke mein me mai main hai hain hua hui hue sabse jile jila zile zila jilewar pichle pichhle mahine mahina aaj kal tak is iss us aur ab baki baaki kya kyaa konse kaun kaunsa kiske kaunse kripya card cards bane bana banaye issued issue made yes no correct haan nahi tum kar sakte ho can do help capabilities you could would want need yes correct no आर्टिसन कार्ड बने बनाया बनाए जारी हाँ हां नहीं सही तुम कर सकते हो मदद नमस्ते नमस्कार हेलो हाय बताओ दिखाओ बताना मुझे हुए हुई हुआ हैं होता होते हुई कुल कितने कितनी कितना क्या कौन कौनसा किस किसका किसमें कौनसे कौनसी में के का की से तक और अब आज कल अभी इस उस पिछले पिछली माह महीने महीना साल वर्ष समय अवधि सभी सारे पूरा राज्य उत्तराखंड जिले जिला जिलेवार जिलावार जिलों संख्या आवेदन आवेदनों पंजीकरण पंजीकृत फॉर्म सीएफए सीएफ़ए ऑनबोर्डिंग ऑनबोर्ड इन्क्यूबेटी इंक्यूबेटी सर्विस सेवा सेवाएं सेवाएँ सेवाओं स्वीकृत लंबित अस्वीकृत स्टाफ कर्मचारी मार्केट लिंकेज बाजार बाज़ार ऑनलाइन ऑफलाइन स्थिति सबसे ज्यादा अधिक कम ऊपर नीचे टॉप पाँच पांच दस ठीक है दिखा बता फिर वही पहले बाद तुलना रिपोर्ट रिपोर्टों आंकड़े आँकड़े जानकारी देहरादून हरिद्वार नैनीताल अल्मोड़ा बागेश्वर चमोली चंपावत चम्पावत पौड़ी गढ़वाल पिथौरागढ़ रुद्रप्रयाग टिहरी ऊधम ऊधमसिंह उधम सिंह नगर उत्तरकाशी जनवरी फरवरी फ़रवरी मार्च अप्रैल मई जून जुलाई अगस्त सितंबर सितम्बर अक्टूबर नवंबर नवम्बर दिसंबर दिसम्बर');
        $set=array_fill_keys(array_merge($vocab,IndicatorCatalog::words(),explode(' ','indicator indicators serial number target achievement performance achieved percentage chart trend comparison yearwise years workshop training sessions participants outreach लक्ष्य उपलब्धि प्रशिक्षण कार्यशाला संकेतक क्रमांक तुलना प्रतिशत प्रदर्शन वार्षिक वर्षवार')),true);
        $parts=preg_split('/[\s.,?!;\-]+/u',$q,-1,PREG_SPLIT_NO_EMPTY);
        if(!$parts||count($parts)>80)return false;
        foreach($parts as $part){
            if(isset($set[$part]))continue;
            if(preg_match('/^(?:[0-9]{1,2}|20[0-9]{2})$/D',$part))continue;
            return false;
        }
        return true;
    }
}
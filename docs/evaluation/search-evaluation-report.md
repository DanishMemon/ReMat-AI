# Search evaluation report

This report scores the existing search pipeline against a synthetic labelled dataset. Labels were assigned independently of system predictions. These figures are not a production performance claim.

## Dataset

- Listings: 500
- Queries: 30
- Labels: `2` highly relevant, `1` partially relevant or a useful alternative, `0` not relevant

## Metrics

- Strict Precision@5 macro-average: 0.940
- Inclusive Precision@5 macro-average: 0.987
- Mean search latency: 2,535.433 ms
- Median search latency: 2,119.098 ms
- Empty queries: 0
- Queries with missing labels in the top 5: 0

If fewer than 5 results are returned, Precision@5 divides by the actual number returned. Empty result lists are recorded as n/a and excluded from the macro-average. Missing labels are treated as not relevant and counted separately.

Strict Precision@5 counts only label `2` as relevant. Inclusive Precision@5 counts labels `1` and `2`.

The ranked list used for Precision@5 is **Matches meeting requirements** first, then **Other relevant materials** above the similarity cutoff. If constraint extraction fails, the semantic fallback list is used. Latency includes MiniLM search and Gemini extraction.

Reports keep only the top 10 ranked results per query. Precision@5 uses the top 5 of that same ranked list.

## Ranking errors

- Q02 `coton fabric`: rank 1 is not highly relevant (label 1).

## Per-query ranking

### Q01 `cotton fabric`

- Extraction: ok
- Latency: 3983.05 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L13 | 855 | Cotton knitted fabric rolls | 0.582 | 2 |
| 2 | exact | L02 | 844 | Cotton greige fabric surplus | 0.576 | 2 |
| 3 | exact | L97 | 939 | Cotton knitted fabric rolls lot 5 | 0.557 | 2 |
| 4 | exact | L03 | 845 | Finished cotton fabric rolls | 0.555 | 2 |
| 5 | exact | L98 | 940 | Cotton knitted fabric rolls lot 6 | 0.539 | 2 |
| 6 | exact | L01 | 843 | Cotton greige fabric rolls | 0.537 | 2 |
| 7 | exact | L79 | 921 | Finished cotton fabric rolls lot 5 | 0.534 | 2 |
| 8 | exact | L16 | 858 | Polycotton fabric rolls | 0.533 | 1 |
| 9 | exact | L55 | 897 | Cotton fabric short rolls | 0.533 | 2 |
| 10 | exact | L70 | 912 | Cotton greige fabric rolls lot 10 | 0.531 | 2 |

### Q02 `coton fabric`

- Extraction: ok
- Latency: 1349.66 ms
- Strict Precision@5: 0.600
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L122 | 964 | Polycotton fabric rolls lot 6 | 0.462 | 1 |
| 2 | exact | L98 | 940 | Cotton knitted fabric rolls lot 6 | 0.456 | 2 |
| 3 | exact | L70 | 912 | Cotton greige fabric rolls lot 10 | 0.438 | 2 |
| 4 | exact | L84 | 926 | Finished cotton fabric rolls lot 10 | 0.436 | 2 |
| 5 | exact | L16 | 858 | Polycotton fabric rolls | 0.434 | 1 |
| 6 | exact | L123 | 965 | Polycotton fabric rolls lot 7 | 0.434 | 1 |
| 7 | exact | L13 | 855 | Cotton knitted fabric rolls | 0.434 | 2 |
| 8 | exact | L66 | 908 | Cotton greige fabric rolls lot 6 | 0.424 | 2 |
| 9 | exact | L117 | 959 | Polycotton fabric rolls lot 1 | 0.424 | 1 |
| 10 | exact | L80 | 922 | Finished cotton fabric rolls lot 6 | 0.423 | 2 |

### Q03 `cotton cloth rolls`

- Extraction: ok
- Latency: 2748.25 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L14 | 856 | Surplus cotton cloth rolls | 0.663 | 2 |
| 2 | exact | L109 | 951 | Surplus cotton cloth rolls lot 9 | 0.627 | 2 |
| 3 | exact | L105 | 947 | Surplus cotton cloth rolls lot 5 | 0.620 | 2 |
| 4 | exact | L110 | 952 | Surplus cotton cloth rolls lot 10 | 0.619 | 2 |
| 5 | exact | L108 | 950 | Surplus cotton cloth rolls lot 8 | 0.606 | 2 |
| 6 | exact | L101 | 943 | Surplus cotton cloth rolls lot 1 | 0.605 | 2 |
| 7 | exact | L107 | 949 | Surplus cotton cloth rolls lot 7 | 0.597 | 2 |
| 8 | exact | L103 | 945 | Surplus cotton cloth rolls lot 3 | 0.595 | 2 |
| 9 | exact | L102 | 944 | Surplus cotton cloth rolls lot 2 | 0.594 | 2 |
| 10 | exact | L104 | 946 | Surplus cotton cloth rolls lot 4 | 0.594 | 2 |

### Q04 `1000 kg cotton cutting waste`

- Extraction: ok
- Latency: 1396.9 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L156 | 998 | Cotton cutting waste bales lot 20 | 0.598 | 2 |
| 2 | exact | L151 | 993 | Cotton cutting waste bales lot 15 | 0.597 | 2 |
| 3 | exact | L146 | 988 | Cotton cutting waste bales lot 10 | 0.594 | 2 |
| 4 | exact | L152 | 994 | Cotton cutting waste bales lot 16 | 0.588 | 2 |
| 5 | exact | L155 | 997 | Cotton cutting waste bales lot 19 | 0.582 | 2 |
| 6 | exact | L148 | 990 | Cotton cutting waste bales lot 12 | 0.556 | 2 |
| 7 | exact | L147 | 989 | Cotton cutting waste bales lot 11 | 0.555 | 2 |
| 8 | exact | L143 | 985 | Cotton cutting waste bales lot 7 | 0.553 | 2 |
| 9 | exact | L150 | 992 | Cotton cutting waste bales lot 14 | 0.552 | 2 |
| 10 | exact | L144 | 986 | Cotton cutting waste bales lot 8 | 0.552 | 2 |

### Q05 `cotton fabric in Lahore`

- Extraction: ok
- Latency: 2009.49 ms
- Strict Precision@5: 0.800
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L85 | 927 | Finished cotton fabric rolls lot 11 | 0.649 | 2 |
| 2 | exact | L75 | 917 | Finished cotton fabric rolls lot 1 | 0.634 | 2 |
| 3 | exact | L117 | 959 | Polycotton fabric rolls lot 1 | 0.623 | 1 |
| 4 | exact | L71 | 913 | Cotton greige fabric rolls lot 11 | 0.622 | 2 |
| 5 | exact | L61 | 903 | Cotton greige fabric rolls lot 1 | 0.617 | 2 |
| 6 | exact | L93 | 935 | Cotton knitted fabric rolls lot 1 | 0.617 | 2 |
| 7 | relevant | L191 | 1033 | Silk fabric remnants lot 1 | 0.693 | 0 |
| 8 | relevant | L147 | 989 | Cotton cutting waste bales lot 11 | 0.654 | 0 |
| 9 | relevant | L194 | 1036 | Silk fabric remnants lot 4 | 0.652 | 0 |
| 10 | relevant | L157 | 999 | Recycled cotton fibre bales lot 1 | 0.641 | 0 |

### Q06 `cotton fabric under 300 PKR`

- Extraction: ok
- Latency: 1660 ms
- Strict Precision@5: 0.600
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L02 | 844 | Cotton greige fabric surplus | 0.496 | 2 |
| 2 | exact | L87 | 929 | Finished cotton fabric rolls lot 13 | 0.496 | 2 |
| 3 | exact | L122 | 964 | Polycotton fabric rolls lot 6 | 0.494 | 1 |
| 4 | exact | L119 | 961 | Polycotton fabric rolls lot 3 | 0.494 | 1 |
| 5 | exact | L90 | 932 | Finished cotton fabric rolls lot 16 | 0.488 | 2 |
| 6 | exact | L73 | 915 | Cotton greige fabric rolls lot 13 | 0.484 | 2 |
| 7 | exact | L69 | 911 | Cotton greige fabric rolls lot 9 | 0.479 | 2 |
| 8 | exact | L66 | 908 | Cotton greige fabric rolls lot 6 | 0.479 | 2 |
| 9 | exact | L124 | 966 | Polycotton fabric rolls lot 8 | 0.477 | 1 |
| 10 | relevant | L25 | 867 | PP woven sack scrap | 0.558 | 0 |

### Q07 `paper rolls`

- Extraction: ok
- Latency: 1639.75 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L30 | 872 | Kraft paper rolls | 0.630 | 2 |
| 2 | exact | L303 | 1145 | Kraft paper rolls lot 9 | 0.629 | 2 |
| 3 | exact | L304 | 1146 | Kraft paper rolls lot 10 | 0.627 | 2 |
| 4 | exact | L306 | 1148 | Kraft paper rolls lot 12 | 0.619 | 2 |
| 5 | exact | L307 | 1149 | Kraft paper rolls lot 13 | 0.617 | 2 |
| 6 | exact | L301 | 1143 | Kraft paper rolls lot 7 | 0.603 | 2 |
| 7 | exact | L302 | 1144 | Kraft paper rolls lot 8 | 0.601 | 2 |
| 8 | exact | L35 | 877 | Kraft paper rolls premium lot | 0.600 | 2 |
| 9 | exact | L309 | 1151 | Kraft paper rolls lot 15 | 0.598 | 2 |
| 10 | exact | L305 | 1147 | Kraft paper rolls lot 11 | 0.597 | 2 |

### Q08 `kraft paper`

- Extraction: ok
- Latency: 1890.78 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L30 | 872 | Kraft paper rolls | 0.616 | 2 |
| 2 | exact | L31 | 873 | Kraft paper sheets | 0.615 | 2 |
| 3 | exact | L29 | 871 | Kraft paper roll surplus | 0.584 | 2 |
| 4 | exact | L304 | 1146 | Kraft paper rolls lot 10 | 0.573 | 2 |
| 5 | exact | L35 | 877 | Kraft paper rolls premium lot | 0.550 | 2 |
| 6 | exact | L320 | 1162 | Kraft paper sheets lot 10 | 0.545 | 2 |
| 7 | exact | L303 | 1145 | Kraft paper rolls lot 9 | 0.545 | 2 |
| 8 | exact | L301 | 1143 | Kraft paper rolls lot 7 | 0.539 | 2 |
| 9 | exact | L319 | 1161 | Kraft paper sheets lot 9 | 0.538 | 2 |
| 10 | exact | L310 | 1152 | Kraft paper rolls lot 16 | 0.533 | 2 |

### Q09 `PET flakes in Karachi`

- Extraction: ok
- Latency: 2344.57 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L226 | 1068 | Clear PET bottle flakes lot 6 | 0.708 | 2 |
| 2 | exact | L232 | 1074 | Clear PET bottle flakes lot 12 | 0.706 | 2 |
| 3 | exact | L223 | 1065 | Clear PET bottle flakes lot 3 | 0.703 | 2 |
| 4 | exact | L224 | 1066 | Clear PET bottle flakes lot 4 | 0.697 | 2 |
| 5 | exact | L225 | 1067 | Clear PET bottle flakes lot 5 | 0.694 | 2 |
| 6 | exact | L228 | 1070 | Clear PET bottle flakes lot 8 | 0.692 | 2 |
| 7 | exact | L227 | 1069 | Clear PET bottle flakes lot 7 | 0.691 | 2 |
| 8 | exact | L242 | 1084 | Clear PET bottle flakes lot 22 | 0.690 | 2 |
| 9 | exact | L221 | 1063 | Clear PET bottle flakes lot 1 | 0.684 | 2 |
| 10 | exact | L222 | 1064 | Clear PET bottle flakes lot 2 | 0.681 | 2 |

### Q10 `HDPE regrind`

- Extraction: ok
- Latency: 4786.9 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L57 | 899 | HDPE drum regrind | 0.607 | 2 |
| 2 | exact | L23 | 865 | Washed HDPE drum regrind | 0.595 | 2 |
| 3 | exact | L262 | 1104 | HDPE drum regrind lot 10 | 0.589 | 2 |
| 4 | exact | L259 | 1101 | HDPE drum regrind lot 7 | 0.573 | 2 |
| 5 | exact | L253 | 1095 | HDPE drum regrind lot 1 | 0.555 | 2 |
| 6 | exact | L260 | 1102 | HDPE drum regrind lot 8 | 0.553 | 2 |
| 7 | exact | L255 | 1097 | HDPE drum regrind lot 3 | 0.553 | 2 |
| 8 | exact | L258 | 1100 | HDPE drum regrind lot 6 | 0.552 | 2 |
| 9 | exact | L261 | 1103 | HDPE drum regrind lot 9 | 0.552 | 2 |
| 10 | exact | L254 | 1096 | HDPE drum regrind lot 2 | 0.548 | 2 |

### Q11 `stainless steel offcuts`

- Extraction: ok
- Latency: 1268.3 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L60 | 902 | Stainless steel offcuts mixed | 0.657 | 2 |
| 2 | exact | L37 | 879 | Stainless steel sheet offcuts | 0.602 | 2 |
| 3 | exact | L362 | 1204 | Stainless steel sheet offcuts lot 10 | 0.546 | 2 |
| 4 | exact | L364 | 1206 | Stainless steel sheet offcuts lot 12 | 0.540 | 2 |
| 5 | exact | L358 | 1200 | Stainless steel sheet offcuts lot 6 | 0.538 | 2 |
| 6 | exact | L361 | 1203 | Stainless steel sheet offcuts lot 9 | 0.530 | 2 |
| 7 | exact | L353 | 1195 | Stainless steel sheet offcuts lot 1 | 0.529 | 2 |
| 8 | exact | L359 | 1201 | Stainless steel sheet offcuts lot 7 | 0.527 | 2 |
| 9 | exact | L357 | 1199 | Stainless steel sheet offcuts lot 5 | 0.522 | 2 |
| 10 | exact | L354 | 1196 | Stainless steel sheet offcuts lot 2 | 0.518 | 2 |

### Q12 `aluminum scrap`

- Extraction: ok
- Latency: 8277.13 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L40 | 882 | Aluminum scrap pieces | 0.678 | 2 |
| 2 | exact | L397 | 1239 | Aluminum scrap pieces lot 1 | 0.645 | 2 |
| 3 | exact | L406 | 1248 | Aluminum scrap pieces lot 10 | 0.640 | 2 |
| 4 | exact | L405 | 1247 | Aluminum scrap pieces lot 9 | 0.637 | 2 |
| 5 | exact | L398 | 1240 | Aluminum scrap pieces lot 2 | 0.636 | 2 |
| 6 | exact | L404 | 1246 | Aluminum scrap pieces lot 8 | 0.634 | 2 |
| 7 | exact | L400 | 1242 | Aluminum scrap pieces lot 4 | 0.622 | 2 |
| 8 | exact | L403 | 1245 | Aluminum scrap pieces lot 7 | 0.614 | 2 |
| 9 | exact | L399 | 1241 | Aluminum scrap pieces lot 3 | 0.613 | 2 |
| 10 | exact | L401 | 1243 | Aluminum scrap pieces lot 5 | 0.602 | 2 |

### Q13 `leather offcuts`

- Extraction: ok
- Latency: 1397.82 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L46 | 888 | Leather offcuts small lot | 0.641 | 2 |
| 2 | exact | L45 | 887 | Chrome-tanned leather offcuts | 0.637 | 2 |
| 3 | exact | L437 | 1279 | Chrome-tanned leather offcuts lot 15 | 0.597 | 2 |
| 4 | exact | L434 | 1276 | Chrome-tanned leather offcuts lot 12 | 0.595 | 2 |
| 5 | exact | L440 | 1282 | Chrome-tanned leather offcuts lot 18 | 0.589 | 2 |
| 6 | exact | L431 | 1273 | Chrome-tanned leather offcuts lot 9 | 0.585 | 2 |
| 7 | exact | L439 | 1281 | Chrome-tanned leather offcuts lot 17 | 0.583 | 2 |
| 8 | exact | L435 | 1277 | Chrome-tanned leather offcuts lot 13 | 0.565 | 2 |
| 9 | exact | L432 | 1274 | Chrome-tanned leather offcuts lot 10 | 0.564 | 2 |
| 10 | exact | L433 | 1275 | Chrome-tanned leather offcuts lot 11 | 0.558 | 2 |

### Q14 `wooden pallets`

- Extraction: ok
- Latency: 1601.27 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L51 | 893 | Wooden pallets small lot | 0.699 | 2 |
| 2 | exact | L50 | 892 | Used wooden export pallets | 0.678 | 2 |
| 3 | exact | L476 | 1318 | Wooden pallets lot 10 | 0.672 | 2 |
| 4 | exact | L475 | 1317 | Wooden pallets lot 9 | 0.649 | 2 |
| 5 | exact | L471 | 1313 | Wooden pallets lot 5 | 0.643 | 2 |
| 6 | exact | L473 | 1315 | Wooden pallets lot 7 | 0.637 | 2 |
| 7 | exact | L474 | 1316 | Wooden pallets lot 8 | 0.636 | 2 |
| 8 | exact | L469 | 1311 | Wooden pallets lot 3 | 0.632 | 2 |
| 9 | exact | L472 | 1314 | Wooden pallets lot 6 | 0.620 | 2 |
| 10 | exact | L468 | 1310 | Wooden pallets lot 2 | 0.617 | 2 |

### Q15 `polyester fabric rolls`

- Extraction: ok
- Latency: 2081.65 ms
- Strict Precision@5: 0.600
- Inclusive Precision@5: 0.800

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L08 | 850 | Polyester fabric roll surplus | 0.726 | 2 |
| 2 | exact | L16 | 858 | Polycotton fabric rolls | 0.720 | 1 |
| 3 | exact | L17 | 859 | Viscose fabric rolls | 0.696 | 0 |
| 4 | exact | L172 | 1014 | Polyester fabric rolls lot 8 | 0.695 | 2 |
| 5 | exact | L169 | 1011 | Polyester fabric rolls lot 5 | 0.690 | 2 |
| 6 | exact | L173 | 1015 | Polyester fabric rolls lot 9 | 0.689 | 2 |
| 7 | exact | L174 | 1016 | Polyester fabric rolls lot 10 | 0.685 | 2 |
| 8 | exact | L175 | 1017 | Polyester fabric rolls lot 11 | 0.680 | 2 |
| 9 | exact | L165 | 1007 | Polyester fabric rolls lot 1 | 0.676 | 2 |
| 10 | exact | L176 | 1018 | Polyester fabric rolls lot 12 | 0.674 | 2 |

### Q16 `denim remnants`

- Extraction: ok
- Latency: 1404.14 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L10 | 852 | Indigo denim cutting remnants | 0.769 | 2 |
| 2 | exact | L207 | 1049 | Indigo denim cutting remnants lot 5 | 0.701 | 2 |
| 3 | exact | L212 | 1054 | Indigo denim cutting remnants lot 10 | 0.693 | 2 |
| 4 | exact | L211 | 1053 | Indigo denim cutting remnants lot 9 | 0.688 | 2 |
| 5 | exact | L204 | 1046 | Indigo denim cutting remnants lot 2 | 0.685 | 2 |
| 6 | exact | L208 | 1050 | Indigo denim cutting remnants lot 6 | 0.683 | 2 |
| 7 | exact | L203 | 1045 | Indigo denim cutting remnants lot 1 | 0.680 | 2 |
| 8 | exact | L209 | 1051 | Indigo denim cutting remnants lot 7 | 0.675 | 2 |
| 9 | exact | L210 | 1052 | Indigo denim cutting remnants lot 8 | 0.672 | 2 |
| 10 | exact | L205 | 1047 | Indigo denim cutting remnants lot 3 | 0.666 | 2 |

### Q17 `1000 kg PET flakes under 230 PKR`

- Extraction: ok
- Latency: 2772.74 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L238 | 1080 | Clear PET bottle flakes lot 18 | 0.549 | 2 |
| 2 | exact | L243 | 1085 | Clear PET bottle flakes lot 23 | 0.549 | 2 |
| 3 | exact | L242 | 1084 | Clear PET bottle flakes lot 22 | 0.542 | 2 |
| 4 | exact | L235 | 1077 | Clear PET bottle flakes lot 15 | 0.540 | 2 |
| 5 | exact | L226 | 1068 | Clear PET bottle flakes lot 6 | 0.536 | 2 |
| 6 | exact | L223 | 1065 | Clear PET bottle flakes lot 3 | 0.535 | 2 |
| 7 | exact | L239 | 1081 | Clear PET bottle flakes lot 19 | 0.534 | 2 |
| 8 | exact | L231 | 1073 | Clear PET bottle flakes lot 11 | 0.533 | 2 |
| 9 | exact | L230 | 1072 | Clear PET bottle flakes lot 10 | 0.528 | 2 |
| 10 | exact | L234 | 1076 | Clear PET bottle flakes lot 14 | 0.522 | 2 |

### Q18 `cotton yarn cones`

- Extraction: ok
- Latency: 1249.73 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L05 | 847 | Cotton yarn leftover cones | 0.787 | 2 |
| 2 | exact | L04 | 846 | Cotton yarn cones 30s | 0.769 | 2 |
| 3 | exact | L58 | 900 | Cotton yarn 30s cones | 0.760 | 2 |
| 4 | exact | L134 | 976 | Cotton yarn cones lot 10 | 0.739 | 2 |
| 5 | exact | L131 | 973 | Cotton yarn cones lot 7 | 0.712 | 2 |
| 6 | exact | L133 | 975 | Cotton yarn cones lot 9 | 0.709 | 2 |
| 7 | exact | L129 | 971 | Cotton yarn cones lot 5 | 0.707 | 2 |
| 8 | exact | L132 | 974 | Cotton yarn cones lot 8 | 0.694 | 2 |
| 9 | exact | L130 | 972 | Cotton yarn cones lot 6 | 0.686 | 2 |
| 10 | exact | L136 | 978 | Cotton yarn cones lot 12 | 0.679 | 2 |

### Q19 `corrugated cardboard sheets in Islamabad`

- Extraction: ok
- Latency: 3326.35 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L326 | 1168 | Corrugated cardboard sheets lot 6 | 0.755 | 2 |
| 2 | exact | L323 | 1165 | Corrugated cardboard sheets lot 3 | 0.752 | 2 |
| 3 | exact | L324 | 1166 | Corrugated cardboard sheets lot 4 | 0.750 | 2 |
| 4 | exact | L327 | 1169 | Corrugated cardboard sheets lot 7 | 0.745 | 2 |
| 5 | exact | L321 | 1163 | Corrugated cardboard sheets lot 1 | 0.735 | 2 |
| 6 | exact | L325 | 1167 | Corrugated cardboard sheets lot 5 | 0.734 | 2 |
| 7 | exact | L328 | 1170 | Corrugated cardboard sheets lot 8 | 0.734 | 2 |
| 8 | exact | L334 | 1176 | Corrugated cardboard sheets lot 14 | 0.732 | 2 |
| 9 | exact | L322 | 1164 | Corrugated cardboard sheets lot 2 | 0.719 | 2 |
| 10 | exact | L32 | 874 | Unused corrugated carton sheets | 0.654 | 2 |

### Q20 `rubber scrap`

- Extraction: ok
- Latency: 3590.34 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L48 | 890 | Natural rubber sheet scrap | 0.611 | 2 |
| 2 | exact | L453 | 1295 | Natural rubber sheet scrap lot 5 | 0.562 | 2 |
| 3 | exact | L450 | 1292 | Natural rubber sheet scrap lot 2 | 0.555 | 2 |
| 4 | exact | L457 | 1299 | Natural rubber sheet scrap lot 9 | 0.551 | 2 |
| 5 | exact | L456 | 1298 | Natural rubber sheet scrap lot 8 | 0.546 | 2 |
| 6 | exact | L449 | 1291 | Natural rubber sheet scrap lot 1 | 0.543 | 2 |
| 7 | exact | L454 | 1296 | Natural rubber sheet scrap lot 6 | 0.543 | 2 |
| 8 | exact | L458 | 1300 | Natural rubber sheet scrap lot 10 | 0.541 | 2 |
| 9 | exact | L49 | 891 | Rubber crumb bags | 0.538 | 2 |
| 10 | exact | L455 | 1297 | Natural rubber sheet scrap lot 7 | 0.524 | 2 |

### Q21 `copper wire scrap`

- Extraction: failed
- Latency: 2095.3 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | semantic | L41 | 883 | Clean copper wire scrap | 0.684 | 2 |
| 2 | semantic | L415 | 1257 | Clean copper wire scrap lot 9 | 0.676 | 2 |
| 3 | semantic | L416 | 1258 | Clean copper wire scrap lot 10 | 0.671 | 2 |
| 4 | semantic | L408 | 1250 | Clean copper wire scrap lot 2 | 0.658 | 2 |
| 5 | semantic | L414 | 1256 | Clean copper wire scrap lot 8 | 0.651 | 2 |
| 6 | semantic | L407 | 1249 | Clean copper wire scrap lot 1 | 0.640 | 2 |
| 7 | semantic | L413 | 1255 | Clean copper wire scrap lot 7 | 0.639 | 2 |
| 8 | semantic | L409 | 1251 | Clean copper wire scrap lot 3 | 0.634 | 2 |
| 9 | semantic | L410 | 1252 | Clean copper wire scrap lot 4 | 0.631 | 2 |
| 10 | semantic | L411 | 1253 | Clean copper wire scrap lot 5 | 0.627 | 2 |

### Q22 `timber offcuts`

- Extraction: ok
- Latency: 4593.29 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L52 | 894 | Kiln-dried timber offcuts | 0.704 | 2 |
| 2 | exact | L486 | 1328 | Kiln-dried timber offcuts lot 10 | 0.640 | 2 |
| 3 | exact | L491 | 1333 | Kiln-dried timber offcuts lot 15 | 0.615 | 2 |
| 4 | exact | L477 | 1319 | Kiln-dried timber offcuts lot 1 | 0.611 | 2 |
| 5 | exact | L489 | 1331 | Kiln-dried timber offcuts lot 13 | 0.608 | 2 |
| 6 | exact | L483 | 1325 | Kiln-dried timber offcuts lot 7 | 0.607 | 2 |
| 7 | exact | L485 | 1327 | Kiln-dried timber offcuts lot 9 | 0.605 | 2 |
| 8 | exact | L484 | 1326 | Kiln-dried timber offcuts lot 8 | 0.604 | 2 |
| 9 | exact | L481 | 1323 | Kiln-dried timber offcuts lot 5 | 0.601 | 2 |
| 10 | exact | L488 | 1330 | Kiln-dried timber offcuts lot 12 | 0.597 | 2 |

### Q23 `surplus fabric rolls`

- Extraction: failed
- Latency: 2103.54 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | semantic | L08 | 850 | Polyester fabric roll surplus | 0.714 | 2 |
| 2 | semantic | L72 | 914 | Cotton greige fabric rolls lot 12 | 0.695 | 2 |
| 3 | semantic | L14 | 856 | Surplus cotton cloth rolls | 0.691 | 2 |
| 4 | semantic | L71 | 913 | Cotton greige fabric rolls lot 11 | 0.682 | 2 |
| 5 | semantic | L69 | 911 | Cotton greige fabric rolls lot 9 | 0.677 | 2 |
| 6 | semantic | L68 | 910 | Cotton greige fabric rolls lot 8 | 0.676 | 2 |
| 7 | semantic | L17 | 859 | Viscose fabric rolls | 0.674 | 1 |
| 8 | semantic | L61 | 903 | Cotton greige fabric rolls lot 1 | 0.674 | 2 |
| 9 | semantic | L73 | 915 | Cotton greige fabric rolls lot 13 | 0.673 | 2 |
| 10 | semantic | L70 | 912 | Cotton greige fabric rolls lot 10 | 0.668 | 2 |

### Q24 `cheap cotton waste for recycling`

- Extraction: failed
- Latency: 2138.4 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | semantic | L151 | 993 | Cotton cutting waste bales lot 15 | 0.622 | 2 |
| 2 | semantic | L156 | 998 | Cotton cutting waste bales lot 20 | 0.618 | 2 |
| 3 | semantic | L141 | 983 | Cotton cutting waste bales lot 5 | 0.607 | 2 |
| 4 | semantic | L146 | 988 | Cotton cutting waste bales lot 10 | 0.597 | 2 |
| 5 | semantic | L06 | 848 | Baled cotton cutting waste | 0.594 | 2 |
| 6 | semantic | L148 | 990 | Cotton cutting waste bales lot 12 | 0.592 | 2 |
| 7 | semantic | L155 | 997 | Cotton cutting waste bales lot 19 | 0.588 | 2 |
| 8 | semantic | L138 | 980 | Cotton cutting waste bales lot 2 | 0.588 | 2 |
| 9 | semantic | L147 | 989 | Cotton cutting waste bales lot 11 | 0.583 | 2 |
| 10 | semantic | L145 | 987 | Cotton cutting waste bales lot 9 | 0.580 | 2 |

### Q25 `new cotton greige fabric`

- Extraction: failed
- Latency: 2136.13 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | semantic | L02 | 844 | Cotton greige fabric surplus | 0.729 | 2 |
| 2 | semantic | L01 | 843 | Cotton greige fabric rolls | 0.623 | 2 |
| 3 | semantic | L70 | 912 | Cotton greige fabric rolls lot 10 | 0.588 | 2 |
| 4 | semantic | L67 | 909 | Cotton greige fabric rolls lot 7 | 0.580 | 2 |
| 5 | semantic | L73 | 915 | Cotton greige fabric rolls lot 13 | 0.561 | 2 |
| 6 | semantic | L66 | 908 | Cotton greige fabric rolls lot 6 | 0.547 | 1 |
| 7 | semantic | L69 | 911 | Cotton greige fabric rolls lot 9 | 0.542 | 1 |
| 8 | semantic | L65 | 907 | Cotton greige fabric rolls lot 5 | 0.538 | 1 |
| 9 | semantic | L61 | 903 | Cotton greige fabric rolls lot 1 | 0.535 | 2 |
| 10 | semantic | L68 | 910 | Cotton greige fabric rolls lot 8 | 0.533 | 1 |

### Q26 `packaging paper`

- Extraction: failed
- Latency: 2060.7 ms
- Strict Precision@5: 0.800
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | semantic | L30 | 872 | Kraft paper rolls | 0.615 | 2 |
| 2 | semantic | L31 | 873 | Kraft paper sheets | 0.602 | 2 |
| 3 | semantic | L304 | 1146 | Kraft paper rolls lot 10 | 0.570 | 2 |
| 4 | semantic | L34 | 876 | Office paper waste bales | 0.569 | 1 |
| 5 | semantic | L296 | 1138 | Kraft paper rolls lot 2 | 0.567 | 2 |
| 6 | semantic | L32 | 874 | Unused corrugated carton sheets | 0.559 | 1 |
| 7 | semantic | L312 | 1154 | Kraft paper sheets lot 2 | 0.558 | 2 |
| 8 | semantic | L298 | 1140 | Kraft paper rolls lot 4 | 0.557 | 2 |
| 9 | semantic | L301 | 1143 | Kraft paper rolls lot 7 | 0.555 | 2 |
| 10 | semantic | L303 | 1145 | Kraft paper rolls lot 9 | 0.552 | 2 |

### Q27 `metal sheet offcuts`

- Extraction: failed
- Latency: 2134.66 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | semantic | L42 | 884 | Mild steel sheet offcuts | 0.669 | 2 |
| 2 | semantic | L37 | 879 | Stainless steel sheet offcuts | 0.611 | 2 |
| 3 | semantic | L39 | 881 | Aluminium sheet offcuts | 0.605 | 2 |
| 4 | semantic | L373 | 1215 | Mild steel sheet offcuts lot 1 | 0.601 | 2 |
| 5 | semantic | L382 | 1224 | Mild steel sheet offcuts lot 10 | 0.594 | 2 |
| 6 | semantic | L374 | 1216 | Mild steel sheet offcuts lot 2 | 0.589 | 2 |
| 7 | semantic | L378 | 1220 | Mild steel sheet offcuts lot 6 | 0.585 | 2 |
| 8 | semantic | L375 | 1217 | Mild steel sheet offcuts lot 3 | 0.581 | 2 |
| 9 | semantic | L381 | 1223 | Mild steel sheet offcuts lot 9 | 0.579 | 2 |
| 10 | semantic | L376 | 1218 | Mild steel sheet offcuts lot 4 | 0.577 | 2 |

### Q28 `plastic regrind`

- Extraction: failed
- Latency: 2685.5 ms
- Strict Precision@5: 0.800
- Inclusive Precision@5: 0.800

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | semantic | L282 | 1124 | PP regrind feedstock lot 10 | 0.531 | 2 |
| 2 | semantic | L278 | 1120 | PP regrind feedstock lot 6 | 0.529 | 2 |
| 3 | semantic | L281 | 1123 | PP regrind feedstock lot 9 | 0.528 | 2 |
| 4 | semantic | L277 | 1119 | PP regrind feedstock lot 5 | 0.520 | 2 |
| 5 | semantic | L27 | 869 | Mixed plastic production scrap | 0.509 | 0 |
| 6 | semantic | L276 | 1118 | PP regrind feedstock lot 4 | 0.506 | 2 |
| 7 | semantic | L26 | 868 | PP regrind pellets feedstock | 0.504 | 2 |
| 8 | semantic | L273 | 1115 | PP regrind feedstock lot 1 | 0.501 | 2 |
| 9 | semantic | L275 | 1117 | PP regrind feedstock lot 3 | 0.497 | 2 |
| 10 | semantic | L280 | 1122 | PP regrind feedstock lot 8 | 0.495 | 2 |

### Q29 `100 kg leather offcuts in Sialkot`

- Extraction: ok
- Latency: 2742.39 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L438 | 1280 | Chrome-tanned leather offcuts lot 16 | 0.663 | 2 |
| 2 | exact | L428 | 1270 | Chrome-tanned leather offcuts lot 6 | 0.640 | 2 |
| 3 | exact | L425 | 1267 | Chrome-tanned leather offcuts lot 3 | 0.640 | 2 |
| 4 | exact | L426 | 1268 | Chrome-tanned leather offcuts lot 4 | 0.635 | 2 |
| 5 | exact | L430 | 1272 | Chrome-tanned leather offcuts lot 8 | 0.635 | 2 |
| 6 | exact | L427 | 1269 | Chrome-tanned leather offcuts lot 5 | 0.633 | 2 |
| 7 | exact | L424 | 1266 | Chrome-tanned leather offcuts lot 2 | 0.629 | 2 |
| 8 | exact | L423 | 1265 | Chrome-tanned leather offcuts lot 1 | 0.620 | 2 |
| 9 | exact | L429 | 1271 | Chrome-tanned leather offcuts lot 7 | 0.616 | 2 |
| 10 | exact | L45 | 887 | Chrome-tanned leather offcuts | 0.443 | 2 |

### Q30 `2000 kg cotton cutting waste`

- Extraction: ok
- Latency: 2594.25 ms
- Strict Precision@5: 1.000
- Inclusive Precision@5: 1.000

| Rank | Section | Key | Listing ID | Title | Similarity | Label |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | exact | L156 | 998 | Cotton cutting waste bales lot 20 | 0.597 | 2 |
| 2 | exact | L151 | 993 | Cotton cutting waste bales lot 15 | 0.589 | 2 |
| 3 | exact | L155 | 997 | Cotton cutting waste bales lot 19 | 0.582 | 2 |
| 4 | exact | L152 | 994 | Cotton cutting waste bales lot 16 | 0.577 | 2 |
| 5 | exact | L144 | 986 | Cotton cutting waste bales lot 8 | 0.550 | 2 |
| 6 | exact | L147 | 989 | Cotton cutting waste bales lot 11 | 0.547 | 2 |
| 7 | exact | L06 | 848 | Baled cotton cutting waste | 0.542 | 2 |
| 8 | exact | L148 | 990 | Cotton cutting waste bales lot 12 | 0.541 | 2 |
| 9 | exact | L139 | 981 | Cotton cutting waste bales lot 3 | 0.537 | 2 |
| 10 | exact | L143 | 985 | Cotton cutting waste bales lot 7 | 0.534 | 2 |

## Limitations

- The dataset is synthetic: 500 listings across several material categories, plus 30 queries.
- Labels are assigned from listing fields with reviewable rules, not from search scores or user-study outcomes.
- Search uses MiniLM ranking plus Gemini constraint extraction. Temporary extraction failures fall back to semantic ranking, matching the live search page.
- Marketplace listings are hidden only for the duration of the evaluation transaction and then rolled back.
- Usability testing has not been completed. Use `docs/evaluation/usability-checklist.md`.

## Rerun

From `web/`, with the MiniLM service running and `GEMINI_API_KEY` set:

```
php artisan search:evaluate
```

Optional: `php artisan search:evaluate --output=../docs/evaluation`
